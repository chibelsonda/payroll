<?php

namespace App\Features\Auth\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;

class TwoFactorService
{
    public function beginSetup(User $user): array
    {
        if ($user->hasTwoFactorEnabled()) {
            throw new InvalidArgumentException('Two-factor authentication is already enabled. Disable it before setting it up again.');
        }

        $secret = $this->base32Encode(random_bytes(20));
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_enabled_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        $issuer = rawurlencode((string) config('app.name'));
        $label = rawurlencode($user->email);

        return [
            'secret' => $secret,
            'otpauth_url' => "otpauth://totp/{$issuer}:{$label}?secret={$secret}&issuer={$issuer}&algorithm=SHA1&digits=6&period=30",
        ];
    }

    public function confirmSetup(User $user, string $code): array
    {
        if (! $user->two_factor_secret || ! $this->verifyTotp($user->two_factor_secret, $code)) {
            throw new InvalidArgumentException('The two-factor authentication code is invalid.');
        }

        $recoveryCodes = collect(range(1, 8))
            ->map(fn (): string => Str::upper(bin2hex(random_bytes(5))))
            ->all();

        $user->forceFill([
            'two_factor_enabled_at' => now(),
            'two_factor_recovery_codes' => $recoveryCodes,
        ])->save();

        return ['recovery_codes' => $recoveryCodes];
    }

    public function verify(User $user, ?string $code): bool
    {
        if (! $user->two_factor_enabled_at || ! $code) {
            return false;
        }

        if ($this->verifyTotp((string) $user->two_factor_secret, $code)) {
            return true;
        }

        $recoveryCodes = $user->two_factor_recovery_codes ?? [];
        foreach ($recoveryCodes as $index => $recoveryCode) {
            if (hash_equals((string) $recoveryCode, (string) $code)) {
                unset($recoveryCodes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($recoveryCodes)])->save();
                return true;
            }
        }

        return false;
    }

    public function disable(User $user, string $password, string $code): void
    {
        if (! Hash::check($password, $user->password) || ! $this->verify($user, $code)) {
            throw new InvalidArgumentException('The password or two-factor authentication code is invalid.');
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_enabled_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();
    }

    private function verifyTotp(string $secret, string $code): bool
    {
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $counter = (int) floor(time() / 30);
        for ($offset = -1; $offset <= 1; $offset++) {
            $binaryCounter = pack('N*', 0) . pack('N*', $counter + $offset);
            $hash = hash_hmac('sha1', $binaryCounter, $this->base32Decode($secret), true);
            $position = ord($hash[19]) & 0x0f;
            $value = ((ord($hash[$position]) & 0x7f) << 24)
                | ((ord($hash[$position + 1]) & 0xff) << 16)
                | ((ord($hash[$position + 2]) & 0xff) << 8)
                | (ord($hash[$position + 3]) & 0xff);

            if (hash_equals(str_pad((string) ($value % 1_000_000), 6, '0', STR_PAD_LEFT), $code)) {
                return true;
            }
        }

        return false;
    }

    private function base32Encode(string $value): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (unpack('C*', $value) as $byte) {
            $bits .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';
        foreach (str_split($bits, 5) as $chunk) {
            $encoded .= $alphabet[bindec(str_pad($chunk, 5, '0'))];
        }

        return $encoded;
    }

    private function base32Decode(string $value): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split(strtoupper($value)) as $character) {
            $position = strpos($alphabet, $character);
            if ($position === false) {
                throw new InvalidArgumentException('Invalid two-factor secret.');
            }
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }

        $bytes = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $bytes .= chr(bindec($chunk));
            }
        }

        return $bytes;
    }
}
