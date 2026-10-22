<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\ApiException;
use App\Core\Clock;
use App\Core\Db;
use App\Core\Env;

/**
 * Star reward balances and redemption (ports StarController / affiliateController maths).
 *
 * StarWIthdrawal.isApproved: 0 pending, 1 approved, 2 rejected. Pending + approved reduce the balance.
 */
final class RewardService
{
    public const TIERS = [5000, 10000];

    public static function redeemable(float $balance): int
    {
        return $balance >= 10000 ? 10000 : ($balance >= 5000 ? 5000 : 0);
    }

    private static function depositBonusSql(string $where): string
    {
        return "SELECT COALESCE(SUM(m.bonus), 0) FROM depositMonitor m
                JOIN depositOrder o ON o.customdepositID = m.depositOrderID $where";
    }

    private static function withdrawalBonusSql(string $where): string
    {
        return "SELECT COALESCE(SUM(m.vbonus), 0) FROM withdrawMonitor m
                JOIN withdrawOrder o ON o.withdrawalID = m.withdrawOrderID $where";
    }

    /** @return array{depositRewards: float, withdrawalRewards: float, alreadyRedeemed: float, balance: float, redeemableAmount: int} */
    public static function customerSummary(int $customerId, ?string $sinceDate = null): array
    {
        $dWhere = 'WHERE o.customerID = ?';
        $wWhere = 'WHERE o.customerID = ?';
        $dp = [$customerId];
        $wp = [$customerId];
        if ($sinceDate !== null) {
            $dWhere .= ' AND o.orderDate >= ?';
            $wWhere .= ' AND o.withorderdate >= ?';
            $dp[] = $sinceDate;
            $wp[] = $sinceDate;
        }
        $dep = (float) Db::val(self::depositBonusSql($dWhere), $dp);
        $wit = (float) Db::val(self::withdrawalBonusSql($wWhere), $wp);
        $used = (float) Db::val('SELECT COALESCE(SUM(withAmount), 0) FROM StarWIthdrawal WHERE customerID = ? AND isApproved IN (0, 1)', [$customerId]);
        return self::shape($dep, $wit, $used);
    }

    public static function affiliateSummary(int $affiliateId): array
    {
        $dep = (float) Db::val(self::depositBonusSql('JOIN regCustomers c ON c.customerID = o.customerID WHERE c.RefeManagerID = ?'), [$affiliateId]);
        $wit = (float) Db::val(self::withdrawalBonusSql('JOIN regCustomers c ON c.customerID = o.customerID WHERE c.RefeManagerID = ?'), [$affiliateId]);
        $used = (float) Db::val('SELECT COALESCE(SUM(withAmount), 0) FROM StarWIthdrawal WHERE affiliateID = ? AND isApproved IN (0, 1)', [$affiliateId]);
        return self::shape($dep, $wit, $used);
    }

    private static function shape(float $dep, float $wit, float $used): array
    {
        $balance = $dep + $wit - $used;
        return [
            'depositRewards' => $dep,
            'withdrawalRewards' => $wit,
            'alreadyRedeemed' => $used,
            'balance' => $balance,
            'redeemableAmount' => self::redeemable($balance),
        ];
    }

    /**
     * Creates a pending reward withdrawal.
     *
     * @param array{type: 'customer'|'affiliate', id: int, customerId: int} $owner
     * @param array{xmAccount?: string, bankAccountId?: int} $target
     */
    public static function redeem(array $owner, int $amount, array $target, bool $bonus = false): array
    {
        if (!in_array($amount, self::TIERS, true)) {
            throw new ApiException('VALIDATION_FAILED', 'Amount must be 5000 or 10000', 400, ['amount' => 'Allowed amounts: 5000, 10000']);
        }

        $since = null;
        if ($bonus) {
            $since = Env::get('BONUS_START_DATE');
            if (!$since) {
                throw new ApiException('FEATURE_DISABLED', 'Bonus rewards are not active', 404);
            }
        }

        $bankId = null;
        if (isset($target['bankAccountId'])) {
            $bankId = (int) $target['bankAccountId'];
            $own = Db::val('SELECT COUNT(*) FROM customerbankData WHERE custBankID = ? AND customerID = ? AND isVisible = 1', [$bankId, $owner['customerId']]);
            if (!$own) {
                throw ApiException::notFound('Bank account not found');
            }
        }

        Db::begin();
        try {
            // Serialise redemptions per owner so concurrent requests cannot overspend the balance.
            Db::run("DECLARE @r int; EXEC @r = sp_getapplock @Resource = ?, @LockMode = 'Exclusive', @LockOwner = 'Transaction', @LockTimeout = 10000;", ["star:{$owner['type']}:{$owner['id']}"]);

            $summary = $owner['type'] === 'affiliate'
                ? self::affiliateSummary($owner['id'])
                : self::customerSummary($owner['id'], $since);
            if ($amount > $summary['balance']) {
                throw new ApiException('INSUFFICIENT_REWARDS', 'Not enough reward balance for this amount', 422, [], ['balance' => $summary['balance']]);
            }

            if ($bonus) {
                $usd = $amount === 5000 ? 20.0 : 40.0;
            } else {
                $usd = (float) Db::val('SELECT withdrawalAmountDoller FROM StarWithdrawalExchange WHERE starwithexchangeID = ?', [$amount <= 5000 ? 1 : 2]);
            }

            $row = [
                $owner['type'] === 'affiliate' ? 'affiliateID' : 'customerID' => $owner['id'],
                'withDate' => Clock::date(),
                'withTime' => Clock::time(),
                'withAmount' => (float) $amount,
                'thatDayBalance' => $summary['balance'] - $amount,
                'isApproved' => 0,
                'status' => 1,
                'amountDoller' => $usd,
            ];

            if ($bankId !== null) {
                $rate = Db::row(
                    'SELECT TOP 1 exchange_rate_id, rate FROM exchangeRate
                     WHERE isActive = 1 AND typeofExchange = 2 AND tradingplatformID = 1 AND PaymentMethod = 100
                     ORDER BY validDate DESC, exchange_rate_id DESC'
                );
                if (!$rate) {
                    throw new ApiException('RATE_NOT_FOUND', 'No USD to LKR rate is configured', 422);
                }
                $row += ['customerBankID' => $bankId, 'ExchangeID' => $rate['exchange_rate_id'], 'rateID' => $rate['exchange_rate_id'], 'rate' => (float) $rate['rate'], 'amountLKR' => $usd * (float) $rate['rate']];
            } else {
                $row += ['XMAccount' => $target['xmAccount']];
            }

            $id = Db::insert('StarWIthdrawal', $row);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollBack();
            throw $e;
        }

        return [
            'id' => $id,
            'date' => $row['withDate'],
            'amount' => (float) $amount,
            'amountUSD' => $usd,
            'amountLKR' => $row['amountLKR'] ?? null,
            'paidTo' => $bankId !== null ? 'Bank Account' : 'XM Account',
            'status' => 'Pending',
        ];
    }

    public static function format(array $r): array
    {
        return [
            'id' => (int) $r['startwithid'],
            'date' => Clock::d($r['withDate']),
            'time' => Clock::t($r['withTime']),
            'amount' => (float) $r['withAmount'],
            'amountUSD' => $r['amountDoller'] !== null ? (float) $r['amountDoller'] : null,
            'amountLKR' => $r['amountLKR'] !== null ? (float) $r['amountLKR'] : null,
            'paidTo' => $r['customerBankID'] !== null ? 'Bank Account' : 'XM Account',
            'status' => match ((int) $r['isApproved']) { 1 => 'Approved', 2 => 'Rejected', default => 'Pending' },
        ];
    }
}
