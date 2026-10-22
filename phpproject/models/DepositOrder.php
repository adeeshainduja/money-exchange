<?php
namespace Models;

use Core\Model;
use PDO;

class DepositOrder extends Model {
    protected static string $table = 'deposit_orders';
    protected static string $primaryKey = 'deposit_id';

    public static function getCustomerRecent(int $customerId, int $limit = 5): array {
        $stmt = self::db()->prepare("
            SELECT do.*, tp.tpart_name, pm.payment_method_name, cb.com_bank_name, cb.com_bank_account_no, dm.comment AS admin_comment
            FROM deposit_orders do
            LEFT JOIN trade_partners tp ON do.depo_trade_partner_id = tp.tpart_id
            LEFT JOIN payment_methods pm ON do.deposit_payment_option = pm.payment_method_id
            LEFT JOIN company_banks cb ON do.deposit_bank_id = cb.com_bank_id
            LEFT JOIN deposit_monitors dm ON do.deposit_id = dm.deposit_order_id
            WHERE do.customer_id = ?
            ORDER BY do.deposit_id DESC
            LIMIT ?
        ");
        $stmt->bindValue(1, $customerId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getCustomerHistory(int $customerId, int $limit = 50): array {
        $stmt = self::db()->prepare("
            SELECT do.*, tp.tpart_name, pm.payment_method_name, cb.com_bank_name, cb.com_bank_account_no, dm.comment AS admin_comment
            FROM deposit_orders do
            LEFT JOIN trade_partners tp ON do.depo_trade_partner_id = tp.tpart_id
            LEFT JOIN payment_methods pm ON do.deposit_payment_option = pm.payment_method_id
            LEFT JOIN company_banks cb ON do.deposit_bank_id = cb.com_bank_id
            LEFT JOIN deposit_monitors dm ON do.deposit_id = dm.deposit_order_id
            WHERE do.customer_id = ?
            ORDER BY do.deposit_id DESC
            LIMIT ?
        ");
        $stmt->bindValue(1, $customerId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getCustomerOngoing(int $customerId): array {
        $stmt = self::db()->prepare("
            SELECT do.*, tp.tpart_name, dm.comment AS admin_comment
            FROM deposit_orders do
            LEFT JOIN trade_partners tp ON do.depo_trade_partner_id = tp.tpart_id
            LEFT JOIN deposit_monitors dm ON do.deposit_id = dm.deposit_order_id
            WHERE do.customer_id = ? AND (do.order_date = CURDATE() OR do.current_status IN ('1', '2'))
            ORDER BY do.deposit_id DESC
        ");
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    public static function countCompleted(int $customerId): int {
        $stmt = self::db()->prepare("SELECT COUNT(*) FROM deposit_orders WHERE customer_id = ? AND current_status = '3'");
        $stmt->execute([$customerId]);
        return (int)$stmt->fetchColumn();
    }

    public static function totalCompletedLKR(int $customerId): float {
        $stmt = self::db()->prepare("SELECT COALESCE(SUM(deposit_amount_lkr), 0) FROM deposit_orders WHERE customer_id = ? AND current_status = '3'");
        $stmt->execute([$customerId]);
        return (float)$stmt->fetchColumn();
    }

    public static function totalCompletedUSD(int $customerId): float {
        $stmt = self::db()->prepare("SELECT COALESCE(SUM(deposit_amount_currency), 0) FROM deposit_orders WHERE customer_id = ? AND current_status = '3'");
        $stmt->execute([$customerId]);
        return (float)$stmt->fetchColumn();
    }
}
