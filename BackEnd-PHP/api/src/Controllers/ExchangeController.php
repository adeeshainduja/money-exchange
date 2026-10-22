<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\Request;
use App\Core\Validator;
use App\Services\RateService;

final class ExchangeController
{
    private function q(Request $r): array
    {
        return Validator::check($_GET, [
            'platformId' => 'required|int',
            'type' => 'required|in:1,2',
        ]);
    }

    public function paymentMethods(Request $r): array
    {
        $q = $this->q($r);
        $rows = Db::all(
            'SELECT e.PaymentMethod, p.PaymentMethodName, p.BGLPartnerCode, e.CurrancyID, c.CurrencyName
             FROM exchangeRate e
             JOIN PaymentMethodlist p ON p.paymentmothodID = e.PaymentMethod
             LEFT JOIN CurrancyList c ON c.CurrencyID = e.CurrancyID
             WHERE e.tradingplatformID = ? AND e.typeofExchange = ? AND e.isActive = 1
             ORDER BY e.PaymentMethod, e.CurrancyID',
            [$q['platformId'], $q['type']]
        );
        return array_map(static fn($x) => [
            'paymentMethodId' => (int) $x['PaymentMethod'],
            'paymentMethodName' => $x['PaymentMethodName'],
            'currencyId' => (int) $x['CurrancyID'],
            'currencyName' => $x['CurrencyName'],
            'bglPartnerCode' => $x['BGLPartnerCode'],
        ], $rows);
    }

    public function currencies(Request $r): array
    {
        $q = Validator::check($_GET, ['platformId' => 'required|int', 'type' => 'required|in:1,2', 'paymentMethodId' => 'required|int']);
        $rows = Db::all(
            'SELECT DISTINCT e.CurrancyID, c.CurrencyName
             FROM exchangeRate e LEFT JOIN CurrancyList c ON c.CurrencyID = e.CurrancyID
             WHERE e.tradingplatformID = ? AND e.typeofExchange = ? AND e.PaymentMethod = ? AND e.isActive = 1',
            [$q['platformId'], $q['type'], $q['paymentMethodId']]
        );
        return array_map(static fn($x) => ['currencyId' => (int) $x['CurrancyID'], 'currencyName' => $x['CurrencyName']], $rows);
    }

    public function rates(Request $r): array
    {
        $q = Validator::check($_GET, ['platformId' => 'required|int', 'type' => 'required|in:1,2', 'paymentMethodId' => 'required|int', 'currencyId' => 'required|int']);
        $rates = $q['type'] === '1'
            ? RateService::forDeposit($q['platformId'], $q['paymentMethodId'], $q['currencyId'])
            : RateService::forWithdrawal($q['platformId'], $q['paymentMethodId'], $q['currencyId']);
        return $rates + ['formula' => 'amount * withdrawalRate / depositRate'];
    }

    public function latest(Request $r): array
    {
        $q = Validator::check($_GET, ['currencyId' => 'required|int']);
        $row = Db::row(
            'SELECT TOP 1 rate, exchange_rate_id FROM exchangeRate WHERE CurrancyID = ? AND isActive = 1 ORDER BY validDate DESC, exchange_rate_id DESC',
            [$q['currencyId']]
        );
        return $row ? ['rate' => (float) $row['rate'], 'rateId' => (int) $row['exchange_rate_id']] : ['rate' => 0, 'rateId' => 0];
    }

    public function companyBanks(Request $r): array
    {
        $rows = Db::all('SELECT comBank, comBankName, combankBranch, comBankAccountNo, AccountName, dailyLimit, BankColor FROM comapnyBank WHERE isActive = 1 ORDER BY comBank');
        return array_map(static fn($b) => [
            'companyBankId' => (int) $b['comBank'],
            'bankName' => $b['comBankName'],
            'branch' => $b['combankBranch'],
            'accountNumber' => $b['comBankAccountNo'],
            'accountName' => $b['AccountName'],
            'dailyLimit' => $b['dailyLimit'],
            'color' => $b['BankColor'],
        ], $rows);
    }
}
