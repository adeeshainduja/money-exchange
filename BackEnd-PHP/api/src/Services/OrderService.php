<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\ApiException;
use App\Core\Clock;
use App\Core\Db;

/** Builds the unified deposit / withdrawal / reward-withdrawal order list (ports Trackmyorder). */
final class OrderService
{
    public const STATUS = [
        1 => 'Pending Order',
        2 => 'BGL agent processing your Order',
        3 => 'Completed',
        4 => 'Failed',
    ];

    public static function label(?int $code): string
    {
        return self::STATUS[$code ?? 0] ?? '_';
    }

    private const DEPOSIT_SQL = "
        SELECT o.customdepositID AS id, o.orderDate AS d, o.orderTime AS t, o.CurrentStatus AS st,
               o.depositAmountcurrency AS sendAmount, o.depositAmountLKR AS receivedAmount, o.xmAccountNumber AS acct,
               o.depositBankID AS bankId, tp.tpartName AS platform, pm.PaymentMethodName AS pmName,
               b.comBankName AS bankName, b.comBankAccountNo AS bankNo,
               (SELECT TOP 1 m.comment FROM depositMonitor m WHERE m.depositOrderID = o.customdepositID) AS msg
        FROM depositOrder o
        LEFT JOIN tradePartners tp ON tp.tpartID = o.depotradepatnerID
        LEFT JOIN PaymentMethodlist pm ON pm.paymentmothodID = o.depositPaymentOption
        LEFT JOIN comapnyBank b ON b.comBank = o.depositBankID
        WHERE o.customerID = ?";

    private const WITHDRAWAL_SQL = "
        SELECT o.withdrawalID AS id, o.withorderdate AS d, o.withordertime AS t, o.orderStatus AS st,
               o.withamountcurr AS sendAmount, o.withdrawAmountLKR AS receivedAmount, o.xmaccountNumber AS acct,
               o.bankID AS bankId, tp.tpartName AS platform, pm.PaymentMethodName AS pmName,
               cb.bankName AS bankName, cb.accountNumber AS bankNo,
               (SELECT TOP 1 m.vcomment FROM withdrawMonitor m WHERE m.withdrawOrderID = o.withdrawalID) AS msg
        FROM withdrawOrder o
        LEFT JOIN tradePartners tp ON tp.tpartID = o.withtradePartnerID
        LEFT JOIN PaymentMethodlist pm ON pm.paymentmothodID = o.withPaymentMethodID
        LEFT JOIN customerbankData cb ON cb.custBankID = o.bankID
        WHERE o.customerID = ?";

    /**
     * @param array{type?: string, status?: int, from?: string, to?: string, today?: bool, limit?: int, includeRewards?: bool} $f
     * @return array<int, array<string, mixed>>
     */
    public static function list(int $customerId, array $f = []): array
    {
        $type = $f['type'] ?? null;
        $out = [];

        if ($type === null || $type === 'deposit') {
            [$sql, $p] = self::filtered(self::DEPOSIT_SQL, 'o.orderDate', 'o.CurrentStatus', $customerId, $f, true);
            foreach (Db::all($sql, $p) as $r) {
                $out[] = self::map($r, 'Deposit', 1, $r['bankId'] !== null ? $r['bankName'] . '[' . $r['bankNo'] . ']' : (string) $r['pmName'], (int) $r['st']);
            }
        }
        if ($type === null || $type === 'withdrawal') {
            [$sql, $p] = self::filtered(self::WITHDRAWAL_SQL, 'o.withorderdate', 'o.orderStatus', $customerId, $f, false);
            foreach (Db::all($sql, $p) as $r) {
                $out[] = self::map($r, 'Withdrawal', 2, $r['bankId'] !== null ? $r['bankName'] . '[' . $r['bankNo'] . ']' : (string) $r['pmName'], (int) $r['st']);
            }
        }
        if ($type === 'reward' || (!empty($f['includeRewards']) && $type === null)) {
            $out = array_merge($out, self::rewardOrders($customerId, $f));
        }

        usort($out, static fn($a, $b) => strcmp($b['orderDate'] . $b['orderTime'], $a['orderDate'] . $a['orderTime']) ?: $b['orderId'] <=> $a['orderId']);
        return isset($f['limit']) ? array_slice($out, 0, $f['limit']) : $out;
    }

    /** Recent orders: latest N of each kind (legacy Trackmyorder/Index took 5 + 5). */
    public static function recent(int $customerId, int $n = 5): array
    {
        $dep = Db::all("SELECT TOP $n * FROM (" . self::DEPOSIT_SQL . ") x ORDER BY d DESC, t DESC, id DESC", [$customerId]);
        $wit = Db::all("SELECT TOP $n * FROM (" . self::WITHDRAWAL_SQL . ") x ORDER BY d DESC, t DESC, id DESC", [$customerId]);
        $out = [];
        foreach ($dep as $r) {
            $out[] = self::map($r, 'Deposit', 1, $r['bankId'] !== null ? $r['bankName'] . '[' . $r['bankNo'] . ']' : (string) $r['pmName'], (int) $r['st']);
        }
        foreach ($wit as $r) {
            $out[] = self::map($r, 'Withdrawal', 2, $r['bankId'] !== null ? $r['bankName'] . '[' . $r['bankNo'] . ']' : (string) $r['pmName'], (int) $r['st']);
        }
        usort($out, static fn($a, $b) => strcmp($b['orderDate'] . $b['orderTime'], $a['orderDate'] . $a['orderTime']));
        return $out;
    }

    public static function one(int $customerId, string $kind, int $id): array
    {
        $sql = $kind === 'deposit' ? self::DEPOSIT_SQL . ' AND o.customdepositID = ?' : self::WITHDRAWAL_SQL . ' AND o.withdrawalID = ?';
        $r = Db::row($sql, [$customerId, $id]);
        if (!$r) {
            throw ApiException::notFound('Order not found');
        }
        $pm = $r['bankId'] !== null ? $r['bankName'] . '[' . $r['bankNo'] . ']' : (string) $r['pmName'];
        return $kind === 'deposit' ? self::map($r, 'Deposit', 1, $pm, (int) $r['st']) : self::map($r, 'Withdrawal', 2, $pm, (int) $r['st']);
    }

    private static function filtered(string $base, string $dateCol, string $statusCol, int $customerId, array $f, bool $statusIsString): array
    {
        $sql = $base;
        $p = [$customerId];
        if (!empty($f['today'])) {
            $sql .= " AND $dateCol = ?";
            $p[] = Clock::date();
        }
        if (!empty($f['from'])) {
            $sql .= " AND $dateCol >= ?";
            $p[] = $f['from'];
        }
        if (!empty($f['to'])) {
            $sql .= " AND $dateCol <= ?";
            $p[] = $f['to'];
        }
        if (!empty($f['status'])) {
            $sql .= " AND $statusCol = ?";
            $p[] = $statusIsString ? (string) $f['status'] : (int) $f['status'];
        }
        return [$sql, $p];
    }

    private static function map(array $r, string $type, int $typeId, string $payment, int $status): array
    {
        return [
            'orderId' => (int) $r['id'],
            'orderType' => $type,
            'orderTypeId' => $typeId,
            'orderDate' => Clock::d($r['d']),
            'orderTime' => Clock::t($r['t']),
            'tradingPlatform' => $r['platform'],
            'platformAccount' => $r['acct'],
            'sendAmount' => (float) $r['sendAmount'],
            'receivedAmount' => (float) $r['receivedAmount'],
            'paymentMethod' => $payment,
            'status' => self::label($status),
            'statusCode' => $status ?: null,
            'message' => $r['msg'],
        ];
    }

    private static function rewardOrders(int $customerId, array $f): array
    {
        $sql = 'SELECT w.startwithid, w.withDate, w.withTime, w.XMAccount, w.amountDoller, w.amountLKR, w.isApproved, w.customerBankID, cb.branchName
                FROM StarWIthdrawal w LEFT JOIN customerbankData cb ON cb.custBankID = w.customerBankID
                WHERE w.customerID = ?';
        $p = [$customerId];
        if (!empty($f['today'])) {
            $sql .= ' AND w.withDate = ? AND (w.data IS NULL OR w.data <> 1)';
            $p[] = Clock::date();
        }
        if (!empty($f['from'])) {
            $sql .= ' AND w.withDate >= ?';
            $p[] = $f['from'];
        }
        if (!empty($f['to'])) {
            $sql .= ' AND w.withDate <= ?';
            $p[] = $f['to'];
        }
        $out = [];
        foreach (Db::all($sql, $p) as $r) {
            $bank = $r['customerBankID'] !== null;
            $out[] = [
                'orderId' => (int) $r['startwithid'],
                'orderType' => 'Rewards Withdrawal',
                'orderTypeId' => 2,
                'orderDate' => Clock::d($r['withDate']),
                'orderTime' => Clock::t($r['withTime']),
                'tradingPlatform' => 'Star Rewards',
                'platformAccount' => $bank ? $r['branchName'] : $r['XMAccount'],
                'sendAmount' => 0.0,
                'receivedAmount' => $bank ? (float) $r['amountLKR'] : (float) $r['amountDoller'],
                'paymentMethod' => $bank ? 'Bank Account' : 'XM Account',
                'status' => (int) $r['isApproved'] === 0 ? 'Pending' : 'Check Your Account',
                'statusCode' => null,
                'message' => null,
            ];
        }
        return $out;
    }
}
