<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Thin PDO wrapper for the existing SQL Server database (pdo_sqlsrv).
 */
final class Db
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'sqlsrv:Server=%s;Database=%s;Encrypt=%s;TrustServerCertificate=%s',
                Env::get('DB_HOST', 'localhost'),
                Env::get('DB_NAME', ''),
                Env::bool('DB_ENCRYPT', true) ? 'yes' : 'no',
                Env::bool('DB_TRUST_CERT', false) ? 'yes' : 'no'
            );
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ];
            if (defined('PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE')) {
                $options[PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE] = true;
            }
            self::$pdo = new PDO($dsn, Env::get('DB_USER'), Env::get('DB_PASS'), $options);
        }
        return self::$pdo;
    }

    /** @return array<int, array<string, mixed>> */
    public static function all(string $sql, array $params = []): array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute(self::bind($params));
        return $st->fetchAll();
    }

    public static function row(string $sql, array $params = []): ?array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute(self::bind($params));
        $r = $st->fetch();
        return $r === false ? null : $r;
    }

    public static function val(string $sql, array $params = []): mixed
    {
        $st = self::pdo()->prepare($sql);
        $st->execute(self::bind($params));
        $r = $st->fetch(PDO::FETCH_NUM);
        return $r === false ? null : $r[0];
    }

    public static function run(string $sql, array $params = []): int
    {
        $st = self::pdo()->prepare($sql);
        $st->execute(self::bind($params));
        return $st->rowCount();
    }

    /** Inserts a row from [column => value] and returns the identity value. */
    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $cols),
            implode(', ', array_fill(0, count($cols), '?'))
        );
        self::run($sql, array_values($data));
        return (int) self::pdo()->lastInsertId();
    }

    /** Updates columns on a single key. */
    public static function update(string $table, array $data, string $keyCol, mixed $keyVal): int
    {
        $set = implode(', ', array_map(static fn($c) => "$c = ?", array_keys($data)));
        return self::run("UPDATE $table SET $set WHERE $keyCol = ?", [...array_values($data), $keyVal]);
    }

    private static function bind(array $params): array
    {
        return array_map(static fn($v) => is_bool($v) ? (int) $v : $v, array_values($params));
    }

    public static function begin(): void
    {
        self::pdo()->beginTransaction();
    }

    public static function commit(): void
    {
        self::pdo()->commit();
    }

    public static function rollBack(): void
    {
        if (self::pdo()->inTransaction()) {
            self::pdo()->rollBack();
        }
    }
}
