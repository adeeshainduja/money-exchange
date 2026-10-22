<?php
namespace Models;

use Core\Model;
use PDO;

class StarReward extends Model {
    protected static string $table = 'star_withdrawals';
    protected static string $primaryKey = 'star_with_id';

    /**
     * Compute available star points balance for a customer
     */
    public static function getCustomerAvailableStars(int $customerId): float {
        $stmt = self::db()->prepare("
            SELECT 
                (
                    COALESCE((
                        SELECT SUM(dm.bonus)
                        FROM deposit_monitors dm
                        JOIN deposit_orders do ON dm.deposit_order_id = do.deposit_id
                        WHERE do.customer_id = :cust_id AND do.current_status = '3'
                    ), 0)
                    +
                    COALESCE((
                        SELECT SUM(wm.vbonus)
                        FROM withdraw_monitors wm
                        JOIN withdraw_orders wo ON wm.withdraw_order_id = wo.withdrawal_id
                        WHERE wo.customer_id = :cust_id2 AND wo.order_status = 3
                    ), 0)
                    -
                    COALESCE((
                        SELECT SUM(sw.with_amount)
                        FROM star_withdrawals sw
                        WHERE sw.customer_id = :cust_id3 AND sw.is_approved != 2
                    ), 0)
                ) AS available_stars
        ");
        $stmt->execute([
            ':cust_id'  => $customerId,
            ':cust_id2' => $customerId,
            ':cust_id3' => $customerId
        ]);
        $val = $stmt->fetchColumn();
        return (float)($val ?? 0);
    }

    public static function getTiers(): array {
        $stmt = self::db()->query("SELECT * FROM star_withdrawal_exchanges ORDER BY star_exchange_amount ASC");
        return $stmt->fetchAll();
    }

    public static function getRedemptionHistory(int $customerId): array {
        $stmt = self::db()->prepare("
            SELECT sw.*, cb.bank_name, cb.account_number
            FROM star_withdrawals sw
            LEFT JOIN customer_banks cb ON sw.customer_bank_id = cb.cust_bank_id
            WHERE sw.customer_id = ?
            ORDER BY sw.star_with_id DESC
        ");
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }
}
