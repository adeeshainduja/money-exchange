<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Password handling for regCustomers.Password.
 *
 * The existing database (and the old .NET portal sharing it) stores plain text, so PASSWORD_MODE
 * defaults to "plain". Set PASSWORD_MODE=bcrypt once the .NET site is retired: new/changed passwords
 * are then hashed, and verify() already accepts both formats so existing plain rows keep working.
 * The column is nvarchar(150), enough for a bcrypt hash (60 chars).
 */
final class Password
{
    public static function verify(string $input, ?string $stored): bool
    {
        if ($stored === null || $stored === '') {
            return false;
        }
        if (str_starts_with($stored, '$2y$')) {
            return password_verify($input, $stored);
        }
        return hash_equals($stored, $input);
    }

    public static function store(string $plain): string
    {
        return Env::get('PASSWORD_MODE', 'plain') === 'bcrypt'
            ? password_hash($plain, PASSWORD_BCRYPT)
            : $plain;
    }
}
