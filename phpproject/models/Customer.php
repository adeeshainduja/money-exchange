<?php
namespace Models;

use Core\Model;
use PDO;

class Customer extends Model {
    protected static string $table = 'reg_customers';
    protected static string $primaryKey = 'customer_id';

    public static function findByEmail(string $email): ?array {
        return self::firstWhere('email', $email);
    }

    public static function updateStage(int $customerId, int $stage): bool {
        return self::update($customerId, ['registration_stage' => $stage]);
    }

    public static function isApproved(int $customerId): bool {
        $customer = self::find($customerId);
        return $customer && (int)$customer['registration_stage'] === 4 && (int)$customer['customer_position'] === 2;
    }
}
