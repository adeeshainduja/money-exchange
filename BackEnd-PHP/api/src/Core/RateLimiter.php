<?php
declare(strict_types=1);

namespace App\Core;

/** File-based fixed-window limiter (no extra services required). */
final class RateLimiter
{
    public static function hit(string $key, int $max, int $windowSeconds): void
    {
        $dir = API_ROOT . '/storage/ratelimit';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $file = $dir . '/' . hash('sha256', $key) . '.json';
        $now = time();
        $state = ['start' => $now, 'count' => 0];

        $fh = @fopen($file, 'c+');
        if ($fh === false) {
            return; // never block users because storage is unwritable
        }
        flock($fh, LOCK_EX);
        $raw = stream_get_contents($fh);
        $saved = $raw ? json_decode($raw, true) : null;
        if (is_array($saved) && ($saved['start'] + $windowSeconds) > $now) {
            $state = $saved;
        }
        $state['count']++;
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($state));
        flock($fh, LOCK_UN);
        fclose($fh);

        if ($state['count'] > $max) {
            throw new ApiException('RATE_LIMITED', 'Too many attempts, please try again later', 429);
        }
    }

    public static function clear(string $key): void
    {
        @unlink(API_ROOT . '/storage/ratelimit/' . hash('sha256', $key) . '.json');
    }
}
