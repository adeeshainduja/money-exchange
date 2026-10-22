<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\ApiException;
use App\Core\Db;

/**
 * Exchange-rate lookups. Ports Deposit/GetCurrencyex and withdrawal/GetCurrencyex.
 *
 * exchangeRate.typeofExchange: 1 = deposit rate, 2 = withdrawal rate.
 * Payment method 100 + currency 10 is the base pair (the LKR-per-USD rate).
 * Both flows convert with:  converted = amount * withdrawalRate / depositRate  (floored to 2 dp).
 */
final class RateService
{
    public const BASE_PAYMENT_METHOD = 100;
    public const BASE_CURRENCY = 10;

    /** @return array{rate: float, id: int}|null */
    public static function lookup(int $platformId, int $type, int $paymentMethod, int $currency): ?array
    {
        $r = Db::row(
            'SELECT TOP 1 rate, exchange_rate_id FROM exchangeRate
             WHERE tradingplatformID = ? AND typeofExchange = ? AND PaymentMethod = ? AND CurrancyID = ? AND isActive = 1
             ORDER BY validDate DESC, exchange_rate_id DESC',
            [$platformId, $type, $paymentMethod, $currency]
        );
        return $r ? ['rate' => (float) $r['rate'], 'id' => (int) $r['exchange_rate_id']] : null;
    }

    private static function need(?array $r): array
    {
        if ($r === null || $r['rate'] <= 0) {
            throw new ApiException('RATE_NOT_FOUND', 'No active exchange rate is configured for this selection', 422);
        }
        return $r;
    }

    /** Deposit: depositRate = base type-1 rate, withdrawalRate = chosen method's type-2 rate (1 for the base pair). */
    public static function forDeposit(int $platformId, int $paymentMethod, int $currency): array
    {
        $depo = self::need(self::lookup($platformId, 1, self::BASE_PAYMENT_METHOD, self::BASE_CURRENCY));
        if ($paymentMethod === self::BASE_PAYMENT_METHOD && $currency === self::BASE_CURRENCY) {
            $with = ['rate' => 1.0, 'id' => 1];
        } else {
            $with = self::need(self::lookup($platformId, 2, $paymentMethod, $currency));
        }
        return self::shape($depo, $with);
    }

    /** Withdrawal: withdrawalRate = base type-2 rate, depositRate = chosen method's type-1 rate (1 for the base pair). */
    public static function forWithdrawal(int $platformId, int $paymentMethod, int $currency): array
    {
        $with = self::need(self::lookup($platformId, 2, self::BASE_PAYMENT_METHOD, self::BASE_CURRENCY));
        if ($paymentMethod === self::BASE_PAYMENT_METHOD && $currency === self::BASE_CURRENCY) {
            $depo = ['rate' => 1.0, 'id' => 1];
        } else {
            $depo = self::need(self::lookup($platformId, 1, $paymentMethod, $currency));
        }
        return self::shape($depo, $with);
    }

    public static function convert(float $amount, float $withdrawalRate, float $depositRate): float
    {
        return floor(round($amount * $withdrawalRate / $depositRate * 100, 6)) / 100;
    }

    /** True when the platform has an active rate row of this type for the payment method + currency. */
    public static function optionExists(int $platformId, int $type, int $paymentMethod, int $currency): bool
    {
        return self::lookup($platformId, $type, $paymentMethod, $currency) !== null;
    }

    private static function shape(array $depo, array $with): array
    {
        return [
            'depositRate' => $depo['rate'],
            'depositRateId' => $depo['id'],
            'withdrawalRate' => $with['rate'],
            'withdrawalRateId' => $with['id'],
        ];
    }
}
