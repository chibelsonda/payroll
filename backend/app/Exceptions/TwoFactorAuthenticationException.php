<?php

namespace App\Exceptions;

use RuntimeException;

class TwoFactorAuthenticationException extends RuntimeException
{
    public function __construct(string $message = 'Two-factor authentication is required.')
    {
        parent::__construct($message);
    }
}
