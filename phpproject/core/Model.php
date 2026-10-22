<?php
namespace Core;

use PDO;

abstract class Model {
    protected static string $table = '';
    protected static string $primaryKey = 'id';

    public static function db(): PDO {
        return Database::getConnection();
    }

    public static function all(string $orderBy = ''): array {
        $sql = "SELECT * FROM " . static::$table;
        if ($orderBy) {
            $sql .= " ORDER BY {$orderBy}";
        }
        $stmt = static::db()->query($sql);
        return $stmt->fetchAll();
    }

    public static function find(mixed $id): ?array {
        $stmt = static::db()->prepare("SELECT * FROM " . static::$table . " WHERE " . static::$primaryKey . " = ? LIMIT 1");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public static function where(string $column, mixed $value, string $operator = '='): array {
        $stmt = static::db()->prepare("SELECT * FROM " . static::$table . " WHERE {$column} {$operator} ?");
        $stmt->execute([$value]);
        return $stmt->fetchAll();
    }

    public static function firstWhere(string $column, mixed $value, string $operator = '='): ?array {
        $stmt = static::db()->prepare("SELECT * FROM " . static::$table . " WHERE {$column} {$operator} ? LIMIT 1");
        $stmt->execute([$value]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public static function insert(array $data): int {
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        
        $sql = "INSERT INTO " . static::$table . " (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = static::db()->prepare($sql);
        $stmt->execute(array_values($data));
        return (int)static::db()->lastInsertId();
    }

    public static function update(mixed $id, array $data): bool {
        $fields = [];
        $values = [];
        foreach ($data as $col => $val) {
            $fields[] = "{$col} = ?";
            $values[] = $val;
        }
        $values[] = $id;

        $sql = "UPDATE " . static::$table . " SET " . implode(', ', $fields) . " WHERE " . static::$primaryKey . " = ?";
        $stmt = static::db()->prepare($sql);
        return $stmt->execute($values);
    }

    public static function delete(mixed $id): bool {
        $stmt = static::db()->prepare("DELETE FROM " . static::$table . " WHERE " . static::$primaryKey . " = ?");
        return $stmt->execute([$id]);
    }
}
