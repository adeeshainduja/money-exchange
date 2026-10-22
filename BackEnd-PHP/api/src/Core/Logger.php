<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Logger
{
    /** Logs an exception and returns a short correlation id for the client. */
    public static function error(Throwable $e): string
    {
        $id = bin2hex(random_bytes(4));
        self::write('error.log', sprintf("[%s] %s %s: %s in %s:%d\n%s\n", date('c'), $id, get_class($e), $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString()));
        return $id;
    }

    public static function write(string $file, string $line): void
    {
        $dir = API_ROOT . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . '/' . $file, $line, FILE_APPEND | LOCK_EX);
    }
}
