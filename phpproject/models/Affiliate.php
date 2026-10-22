<?php
namespace Models;

use Core\Model;
use PDO;

class Affiliate extends Model {
    protected static string $table = 'refer_managers';
    protected static string $primaryKey = 'refer_mgt_id';

    public static function findByCustomerId(int $customerId): ?array {
        return self::firstWhere('customer_id', $customerId);
    }

    public static function getLinkClickCount(int $referMgtId): int {
        $stmt = self::db()->prepare("SELECT COALESCE(SUM(click_count), 0) FROM link_clicks WHERE refer_mgt_id = ?");
        $stmt->execute([$referMgtId]);
        return (int)$stmt->fetchColumn();
    }

    public static function getDownlineMembers(int $referMgtId): array {
        $stmt = self::db()->prepare("
            SELECT customer_id, fname, lname, email, registration_stage, customer_position, date_of_join
            FROM reg_customers
            WHERE refer_manager_id = ?
            ORDER BY customer_id DESC
        ");
        $stmt->execute([$referMgtId]);
        return $stmt->fetchAll();
    }

    public static function getDownlineMemberCount(int $referMgtId): int {
        $stmt = self::db()->prepare("SELECT COUNT(*) FROM reg_customers WHERE refer_manager_id = ?");
        $stmt->execute([$referMgtId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Compute Affiliate Commission Points
     */
    public static function getAffiliateAvailablePoints(int $referMgtId): float {
        $stmt = self::db()->prepare("
            SELECT 
                (
                    COALESCE((
                        SELECT SUM(dm.affiliate_bonus)
                        FROM reg_customers rc
                        JOIN deposit_orders do ON rc.customer_id = do.customer_id
                        JOIN deposit_monitors dm ON do.deposit_id = dm.deposit_order_id
                        WHERE rc.refer_manager_id = :aff_id AND do.current_status = '3'
                    ), 0)
                    +
                    COALESCE((
                        SELECT SUM(wm.w_affiliate_bonus)
                        FROM reg_customers rc
                        JOIN withdraw_orders wo ON rc.customer_id = wo.customer_id
                        JOIN withdraw_monitors wm ON wo.withdrawal_id = wm.withdraw_order_id
                        WHERE rc.refer_manager_id = :aff_id2 AND wo.order_status = 3
                    ), 0)
                    -
                    COALESCE((
                        SELECT SUM(sw.with_amount)
                        FROM star_withdrawals sw
                        WHERE sw.affiliate_id = :aff_id3 AND sw.is_approved != 2
                    ), 0)
                ) AS affiliate_points
        ");
        $stmt->execute([
            ':aff_id'  => $referMgtId,
            ':aff_id2' => $referMgtId,
            ':aff_id3' => $referMgtId
        ]);
        $val = $stmt->fetchColumn();
        return (float)($val ?? 0);
    }
}
