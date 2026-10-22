<?php
namespace Models;

use Core\Model;
use PDO;

class WithdrawOrder extends Model {
    protected static string $table = 'withdraw_orders';
    protected static string $primaryKey = 'withdrawal_id';

    public static function getCustomerRecent(int $customerId, int $limit = 5): array {
        $stmt = self::db()->prepare("
            SELECT wo.*, tp.tpart_name, cb.bank_name, cb.branch_name, cb.account_number, cb.bank_username, wm.vcomment AS admin_comment
            FROM withdraw_orders wo
            LEFT JOIN trade_partners tp ON wo.with_trade_partner_id = tp.tpart_id
            LEFT JOIN customer_banks cb ON wo.bank_id = cb.cust_bank_id
            LEFT JOIN withdraw_monitors wm ON wo.withdrawal_id = wm.withdraw_order_id
            WHERE wo.customer_id = ?
            ORDER BY wo.withdrawal_id DESC
            LIMIT ?
        ");
        $stmt->bindValue(1, $customerId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getCustomerHistory(int $customerId, int $limit = 50): array {
        $stmt = self::db()->prepare("
            SELECT wo.*, tp.tpart_name, cb.bank_name, cb.branch_name, cb.account_number, cb.bank_username, wm.vcomment AS admin_comment
            FROM withdraw_orders wo
            LEFT JOIN trade_partners tp ON wo.with_trade_partner_id = tp.tpart_id
            LEFT JOIN customer_banks cb ON wo.bank_id = cb.cust_bank_id
            LEFT JOIN withdraw_monitors wm ON wo.withdrawal_id = wm.withdraw_order_id
            WHERE wo.customer_id = ?
            ORDER BY wo.withdrawal_id DESC
            LIMIT ?
        ");
        $stmt->bindValue(1, $customerId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getCustomerOngoing(int $customerId): array {
        $stmt = self::db()->prepare("
            SELECT wo.*, tp.tpart_name, wm.vcomment AS admin_comment
            FROM withdraw_orders wo
            LEFT JOIN trade_partners tp ON wo.with_trade_partner_id = tp.tpart_id
            LEFT JOIN withdraw_monitors wm ON wo.withdrawal_id = wm.withdraw_order_id
            WHERE wo.customer_id = ? AND (wo.with_order_date = CURDATE() OR wo.order_status IN (1, 2))
            ORDER BY wo.withdrawal_id DESC
        ");
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    public static function countCompleted(int $customerId): int {
        $stmt = self::db()->prepare("SELECT COUNT(*) FROM withdraw_orders WHERE customer_id = ? AND order_status = 3");
        $stmt->execute([$customerId]);
        return (int)$stmt->fetchColumn();
    }

    public static function totalCompletedLKR(int $customerId): float {
        $stmt = self::db()->prepare("SELECT COALESCE(SUM(withdraw_amount_lkr), 0) FROM withdraw_orders WHERE customer_id = ? AND order_status = 3");
        $stmt->execute([$customerId]);
        return (float)$stmt->fetchColumn();
    }

    public static function totalCompletedUSD(int $customerId): float {
        $stmt = self::db()->prepare("SELECT COALESCE(SUM(with_amount_curr), 0) FROM withdraw_orders WHERE customer_id = ? AND order_status = 3");
        $stmt->execute([$customerId]);
        return (float)$stmt->fetchColumn();
    }
}
