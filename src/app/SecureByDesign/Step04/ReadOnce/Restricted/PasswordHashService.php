<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step04\ReadOnce\Restricted;

use Illuminate\Support\Facades\Hash;

final class PasswordHashService
{
    public function hash(PlainPassword $password): string
    {
        return Hash::make($password->consume());
    }
}