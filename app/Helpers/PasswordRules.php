<?php

namespace App\Helpers;

use Illuminate\Validation\Rules\Password;

final class PasswordRules
{
    /**
     * Shared strength rules for creating or replacing a password.
     *
     * @return array<int, string|Password>
     */
    public static function rules(): array
    {
        return [
            'string',
            'max:64',
            Password::min(8)->mixedCase()->numbers()->symbols(),
        ];
    }
}
