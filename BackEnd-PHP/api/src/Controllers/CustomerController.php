<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;

final class CustomerController
{
    public function me(Request $r): array
    {
        $u = Db::row(
            'SELECT customerID, FName, LName, MobileNumber, email, addressNo, Street, city_town, RegistrationStage, customerPosition
             FROM regCustomers WHERE customerID = ?',
            [$r->user['customerID']]
        );
        return [
            'customerId' => (int) $u['customerID'],
            'firstName' => $u['FName'],
            'lastName' => $u['LName'],
            'mobileNumber' => $u['MobileNumber'],
            'email' => $u['email'],
            'addressNo' => $u['addressNo'],
            'street' => $u['Street'],
            'cityTown' => $u['city_town'],
            'registrationStage' => (int) $u['RegistrationStage'],
            'customerPosition' => (int) $u['customerPosition'],
            'isAffiliate' => Auth::isAffiliate((int) $u['customerID']),
        ];
    }

    public function terms(Request $r): array
    {
        return ['html' => '<p>Terms and conditions are published by BGL Capital. Update this content in CustomerController::terms().</p>'];
    }

    // ---- bank accounts -------------------------------------------------

    public function banks(Request $r): array
    {
        return array_map([self::class, 'bank'], Db::all(
            'SELECT custBankID, Bankusername, bankName, branchName, accountNumber FROM customerbankData
             WHERE customerID = ? AND isVisible = 1 ORDER BY custBankID DESC',
            [$r->user['customerID']]
        ));
    }

    public function addBank(Request $r): array
    {
        $in = Validator::check($r->body(), [
            'accountHolderName' => 'required|max:150',
            'bankName' => 'required|max:150',
            'branchName' => 'max:150',
            'accountNumber' => 'required|max:150',
        ]);
        $id = Db::insert('customerbankData', [
            'Bankusername' => $in['accountHolderName'],
            'bankName' => $in['bankName'],
            'branchName' => $in['branchName'],
            'accountNumber' => $in['accountNumber'],
            'isVisible' => 1,
            'customerID' => $r->user['customerID'],
        ]);
        Response::ok([
            'bankAccountId' => $id,
            'accountHolderName' => $in['accountHolderName'],
            'bankName' => $in['bankName'],
            'branchName' => $in['branchName'],
            'accountNumber' => $in['accountNumber'],
        ], 201);
    }

    public function deleteBank(Request $r): array
    {
        $n = Db::run(
            'UPDATE customerbankData SET isVisible = 0 WHERE custBankID = ? AND customerID = ? AND isVisible = 1',
            [(int) $r->params['bankAccountId'], $r->user['customerID']]
        );
        if (!$n) {
            throw ApiException::notFound('Bank account not found');
        }
        return [];
    }

    private static function bank(array $b): array
    {
        return [
            'bankAccountId' => (int) $b['custBankID'],
            'accountHolderName' => $b['Bankusername'],
            'bankName' => $b['bankName'],
            'branchName' => $b['branchName'],
            'accountNumber' => $b['accountNumber'],
        ];
    }

    // ---- trading platforms --------------------------------------------

    public function platforms(Request $r): array
    {
        $rows = Db::all(
            'SELECT t.tpartID, t.tpartName, t.tpartImage, t.TradePatnerName, t.isDeposit, t.isWithdrawal,
                    t.depoMinLimit, t.depoMaxLimit, t.WithMinLimit, t.WithMaxLimit, p.PlatformName
             FROM tradePartners t
             LEFT JOIN customerPlatformData p ON p.TradingplatformID = t.tpartID AND p.customerID = ?
             WHERE t.isActive = 1 ORDER BY t.tpartID',
            [$r->user['customerID']]
        );
        return array_map([self::class, 'platform'], $rows);
    }

    public function saveMyAccount(Request $r): array
    {
        $pid = (int) $r->params['platformId'];
        $in = Validator::check($r->body(), ['accountName' => 'required|max:150']);
        if (!Db::val('SELECT COUNT(*) FROM tradePartners WHERE tpartID = ? AND isActive = 1', [$pid])) {
            throw ApiException::notFound('Platform not found');
        }
        $existing = Db::val('SELECT TOP 1 custTradeID FROM customerPlatformData WHERE TradingplatformID = ? AND customerID = ?', [$pid, $r->user['customerID']]);
        if ($existing) {
            Db::update('customerPlatformData', ['PlatformName' => $in['accountName'], 'accountNumber' => $in['accountName']], 'custTradeID', $existing);
        } else {
            Db::insert('customerPlatformData', ['customerID' => $r->user['customerID'], 'TradingplatformID' => $pid, 'PlatformName' => $in['accountName'], 'accountNumber' => $in['accountName']]);
        }
        return ['accountName' => $in['accountName']];
    }

    public function limits(Request $r): array
    {
        $type = (string) $r->query('type', '');
        if (!in_array($type, ['deposit', 'withdrawal'], true)) {
            throw ApiException::validation(['type' => 'Use deposit or withdrawal']);
        }
        $flag = $type === 'deposit' ? 'isDeposit' : 'isWithdrawal';
        [$min, $max] = $type === 'deposit' ? ['depoMinLimit', 'depoMaxLimit'] : ['WithMinLimit', 'WithMaxLimit'];
        $row = Db::row("SELECT $min AS mn, $max AS mx FROM tradePartners WHERE tpartID = ? AND isActive = 1 AND $flag = 1", [(int) $r->params['platformId']]);
        if (!$row) {
            throw ApiException::notFound('No data found');
        }
        return ['min' => $row['mn'], 'max' => $row['mx']];
    }

    public static function platform(array $t): array
    {
        return [
            'platformId' => (int) $t['tpartID'],
            'name' => $t['tpartName'],
            'image' => $t['tpartImage'],
            'tradePartnerName' => $t['TradePatnerName'],
            'isDeposit' => (bool) $t['isDeposit'],
            'isWithdrawal' => (bool) $t['isWithdrawal'],
            'deposit' => ['min' => $t['depoMinLimit'], 'max' => $t['depoMaxLimit']],
            'withdrawal' => ['min' => $t['WithMinLimit'], 'max' => $t['WithMaxLimit']],
            'myAccount' => $t['PlatformName'] ?? null,
        ];
    }
}
