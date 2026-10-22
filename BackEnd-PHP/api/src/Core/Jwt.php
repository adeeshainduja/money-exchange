<?php
declare(strict_types=1);

namespace App\Core;

/** Minimal HS256 JWT implementation. */
final class Jwt
{
    public static function encode(array $claims, int $ttl): string
    {
        $now = time();
        $claims += ['iat' => $now, 'exp' => $now + $ttl];
        $h = self::b64(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $p = self::b64(json_encode($claims));
        return "$h.$p." . self::b64(hash_hmac('sha256', "$h.$p", self::secret(), true));
    }

    /** @return array<string, mixed>|null null when invalid or expired */
    public static function decode(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$h, $p, $s] = $parts;
        $expected = self::b64(hash_hmac('sha256', "$h.$p", self::secret(), true));
        if (!hash_equals($expected, $s)) {
            return null;
        }
        $header = json_decode(self::unb64($h), true);
        $claims = json_decode(self::unb64($p), true);
        if (!is_array($header) || ($header['alg'] ?? '') !== 'HS256' || !is_array($claims)) {
            return null;
        }
        if (($claims['exp'] ?? 0) < time()) {
            return null;
        }
        return $claims;
    }

    private static function secret(): string
    {
        $s = Env::get('JWT_SECRET', '');
        if (strlen($s) < 32) {
            throw new \RuntimeException('JWT_SECRET must be set to at least 32 characters');
        }
        return $s;
    }

    private static function b64(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    private static function unb64(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/'));
    }
}
