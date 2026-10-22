<?php
namespace Models;

use Core\Model;

class CustomerBank extends Model {
    protected static string $table = 'customer_banks';
    protected static string $primaryKey = 'cust_bank_id';

    public static function getActiveByCustomer(int $customerId): array {
        $stmt = self::db()->prepare("SELECT * FROM customer_banks WHERE customer_id = ? AND is_visible = 1 ORDER BY cust_bank_id DESC");
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    public static function softDelete(int $bankId, int $customerId): bool {
        $stmt = self::db()->prepare("UPDATE customer_banks SET is_visible = 0 WHERE cust_bank_id = ? AND customer_id = ?");
        return $stmt->execute([$bankId, $customerId]);
    }
}
