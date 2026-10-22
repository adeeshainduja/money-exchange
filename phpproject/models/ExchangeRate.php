<?php
namespace Models;

use Core\Model;

class ExchangeRate extends Model {
    protected static string $table = 'exchange_rates';
    protected static string $primaryKey = 'exchange_rate_id';

    public static function getRate(int $platformId, int $typeOfExchange, int $paymentMethodId, int $currencyId): ?array {
        $stmt = self::db()->prepare("
            SELECT * FROM exchange_rates 
            WHERE trading_platform_id = ? AND typeof_exchange = ? AND payment_method_id = ? AND currency_id = ? AND is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$platformId, $typeOfExchange, $paymentMethodId, $currencyId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getBaseDepositRate(int $platformId = 1): float {
        $stmt = self::db()->prepare("
            SELECT rate FROM exchange_rates 
            WHERE trading_platform_id = ? AND typeof_exchange = 1 AND payment_method_id = 100 AND currency_id = 10 AND is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$platformId]);
        $val = $stmt->fetchColumn();
        return $val ? (float)$val : 310.0;
    }

    public static function getBaseWithdrawalRate(int $platformId = 1): float {
        $stmt = self::db()->prepare("
            SELECT rate FROM exchange_rates 
            WHERE trading_platform_id = ? AND typeof_exchange = 2 AND payment_method_id = 100 AND currency_id = 10 AND is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$platformId]);
        $val = $stmt->fetchColumn();
        return $val ? (float)$val : 300.0;
    }
}
