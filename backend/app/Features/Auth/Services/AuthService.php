<?php

namespace App\Features\Auth\Services;

use App\Exceptions\InvalidCredentialsException;
use App\Exceptions\TwoFactorAuthenticationException;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use InvalidArgumentException;

class AuthService
{
    protected UserService $userService;
    protected TwoFactorService $twoFactorService;

    public function __construct(UserService $userService, TwoFactorService $twoFactorService)
    {
        $this->userService = $userService;
        $this->twoFactorService = $twoFactorService;
    }
    /**
     * Register a new user and create associated records
     *
     * @param array $data Registration data including first_name, last_name, email, password, role
     * @return array Array containing the created user
     * @throws \Exception If user creation fails or validation errors occur
     */
    public function register(array $data): array
    {
        // Remove role from data (not stored in users table)
        // Users don't get roles until they create/join a company
        unset($data['role']);

        // Registration must never overwrite an existing account. Invited existing
        // users should authenticate normally and then accept the invitation token.
        $existingUser = User::where('email', $data['email'])->first();

        if ($existingUser) {
            throw new InvalidArgumentException('An account already exists for this email address.');
        }

        $user = $this->userService->createUser($data);

        // Do NOT assign roles during registration - user has no company yet
        // Roles will be assigned when user creates a company (becomes owner/admin)
        // or when user is invited to join a company

        // Do NOT create employee record during registration
        // Employee records are created when user joins a company

        // Always log in the user after registration (for public self-registration)
        Auth::login($user);

        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        // Trigger email verification notification
        event(new Registered($user));

        return [
            'user' => $user,
            'token' => $user->createToken('api')->plainTextToken,
        ];
    }

    /**
     * Authenticate a user with email and password
     *
     * @param array $credentials Login credentials (email and password)
     * @return array Array containing the authenticated user
     * @throws \Exception If credentials are invalid
     */
    public function login(array $credentials, ?Request $request = null): array
    {
        $otp = $credentials['otp'] ?? null;
        unset($credentials['otp']);

        if (!Auth::attempt($credentials)) {
            throw new InvalidCredentialsException();
        }

        $request ??= request();

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        /** @var User $user */
        $user = Auth::user();

        if ($user->hasTwoFactorEnabled() && ! $this->twoFactorService->verify($user, $otp)) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
            }
            throw new TwoFactorAuthenticationException($otp
                ? 'The two-factor authentication code is invalid.'
                : 'A two-factor authentication code is required.');
        }

        // Only load employee relationship if user is an employee
        if ($user->isEmployee()) {
            $user->load('employee');
        }

        return [
            'user' => $user,
            'token' => $user->createToken('api')->plainTextToken,
        ];
    }

    /**
     * Logout the current user
     *
     * @param \Illuminate\Http\Request $request The current HTTP request
     * @return void
     */
    public function logout(Request $request): void
    {
        $user = $request->user();

        if ($user?->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    /**
     * Send a password reset link without revealing whether an email exists.
     */
    public function sendPasswordResetLink(string $email): void
    {
        Password::sendResetLink(['email' => $email]);
    }

    /**
     * Reset a password and invalidate all existing API tokens and sessions.
     */
    public function resetPassword(array $data): void
    {
        $status = Password::reset(
            $data,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $user->tokens()->delete();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw new InvalidArgumentException(__($status));
        }
    }

    /**
     * Change the authenticated user's password after verifying the old one.
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw new InvalidArgumentException('The current password is incorrect.');
        }

        $user->forceFill([
            'password' => Hash::make($newPassword),
            'remember_token' => Str::random(60),
        ])->save();

        $user->tokens()->delete();
    }

    public function twoFactorService(): TwoFactorService
    {
        return $this->twoFactorService;
    }

    /**
     * Get the currently authenticated user with relationships loaded
     *
     * @param \Illuminate\Http\Request $request The current HTTP request
     * @return User The authenticated user with appropriate relationships loaded
     */
    public function getCurrentUser(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        // Get fresh user instance to ensure we have latest data (including newly attached companies)
        $user = $user->fresh();

        // Load employee and roles relationships
        $user->load(['employee', 'roles']);

        return $user;
    }
}
