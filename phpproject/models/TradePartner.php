<?php
namespace Models;

use Core\Model;

class TradePartner extends Model {
    protected static string $table = 'trade_partners';
    protected static string $primaryKey = 'tpart_id';

    public static function getActiveDeposits(): array {
        $stmt = self::db()->query("SELECT * FROM trade_partners WHERE is_active = 1 AND is_deposit = 1 ORDER BY tpart_id ASC");
        return $stmt->fetchAll();
    }

    public static function getActiveWithdrawals(): array {
        $stmt = self::db()->query("SELECT * FROM trade_partners WHERE is_active = 1 AND is_withdrawal = 1 ORDER BY tpart_id ASC");
        return $stmt->fetchAll();
    }
}
