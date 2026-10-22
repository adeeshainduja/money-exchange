<?php
declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;

/** All business dates/times are Sri Lanka time, as in the old portal. */
final class Clock
{
    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('Asia/Colombo'));
    }

    public static function date(): string
    {
        return self::now()->format('Y-m-d');
    }

    public static function time(): string
    {
        return self::now()->format('H:i:s');
    }

    public static function dateTime(): string
    {
        return self::now()->format('Y-m-d H:i:s');
    }

    /** Normalises a SQL Server time/date value ("14:30:11.0000000") for output. */
    public static function t(mixed $v): ?string
    {
        return $v === null ? null : substr((string) $v, 0, 8);
    }

    public static function d(mixed $v): ?string
    {
        return $v === null ? null : substr((string) $v, 0, 10);
    }
}
