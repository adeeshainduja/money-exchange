<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Clock;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Core\Upload;
use App\Core\Validator;
use App\Services\OrderService;
use App\Services\RateService;

/**
 * Deposit: the customer pays `payAmount` (in the chosen currency) and the platform account is credited
 * `creditAmount` = payAmount * withdrawalRate / depositRate. In the database these are
 * depositAmountcurrency (paid) and depositAmountLKR (credited, platform currency) respectively.
 */
final class DepositController
{
    public function formOptions(Request $r): array
    {
        $ex = new ExchangeController();
        $platforms = Db::all(
            'SELECT t.tpartID, t.tpartName, t.tpartImage, t.TradePatnerName, t.isDeposit, t.isWithdrawal,
                    t.depoMinLimit, t.depoMaxLimit, t.WithMinLimit, t.WithMaxLimit, p.PlatformName
             FROM tradePartners t
             LEFT JOIN customerPlatformData p ON p.TradingplatformID = t.tpartID AND p.customerID = ?
             WHERE t.isActive = 1 AND t.isDeposit = 1 ORDER BY t.tpartID',
            [$r->user['customerID']]
        );
        return [
            'companyBanks' => $ex->companyBanks($r),
            'platforms' => array_map([CustomerController::class, 'platform'], $platforms),
        ];
    }

    public function create(Request $r): array
    {
        $in = Validator::check($r->body(), [
            'platformId' => 'required|int',
            'platformAccountNumber' => 'required|max:100',
            'paymentMethodId' => 'required|int',
            'currencyId' => 'required|int',
            'payAmount' => 'required|num|min:0.01',
            'companyBankId' => 'int',
            'outsideWithdrawalPlatformId' => 'max:100',
        ]);

        $platform = Db::row('SELECT tpartID, depoMinLimit, depoMaxLimit FROM tradePartners WHERE tpartID = ? AND isActive = 1 AND isDeposit = 1', [$in['platformId']]);
        if (!$platform) {
            throw ApiException::validation(['platformId' => 'This platform is not available for deposits']);
        }
        if (!RateService::optionExists($in['platformId'], 1, $in['paymentMethodId'], $in['currencyId'])
            && !RateService::optionExists($in['platformId'], 2, $in['paymentMethodId'], $in['currencyId'])) {
            throw ApiException::validation(['paymentMethodId' => 'This payment method / currency is not available']);
        }

        $isBank = $in['paymentMethodId'] === RateService::BASE_PAYMENT_METHOD;
        $bankId = null;
        if ($isBank) {
            $bankId = $in['companyBankId'];
            if (!$bankId || !Db::val('SELECT COUNT(*) FROM comapnyBank WHERE comBank = ? AND isActive = 1', [$bankId])) {
                throw ApiException::validation(['companyBankId' => 'Select the bank you deposited to']);
            }
        }

        // Rates and the credited amount are always computed on the server.
        $rates = RateService::forDeposit($in['platformId'], $in['paymentMethodId'], $in['currencyId']);
        $credit = RateService::convert($in['payAmount'], $rates['withdrawalRate'], $rates['depositRate']);

        if ($platform['depoMinLimit'] !== null && $credit < $platform['depoMinLimit']) {
            throw new ApiException('LIMIT_EXCEEDED', 'Minimum deposit amount is ' . $platform['depoMinLimit'], 400, ['payAmount' => 'Below the minimum']);
        }
        if ($platform['depoMaxLimit'] !== null && $credit > $platform['depoMaxLimit']) {
            throw new ApiException('LIMIT_EXCEEDED', 'Maximum deposit amount is ' . $platform['depoMaxLimit'], 400, ['payAmount' => 'Above the maximum']);
        }

        $file = Upload::save($r->file('proof'), 'deposit', 'proof');
        try {
            $id = Db::insert('depositOrder', [
                'customerID' => $r->user['customerID'],
                'depotradepatnerID' => $in['platformId'],
                'depositPaymentOption' => $in['paymentMethodId'],
                'depositCurrency' => $in['currencyId'],
                'depositAmountcurrency' => $in['payAmount'],
                'xmAccountNumber' => $in['platformAccountNumber'],
                'depositAmountLKR' => $credit,
                'depositBankID' => $bankId,
                'depsitFile' => $file['path'],
                'orderDate' => Clock::date(),
                'orderTime' => Clock::time(),
                'exchangerRateID' => $rates['depositRateId'],
                'CurrentStatus' => '1',
                'depositCurrencyRate' => $rates['depositRate'],
                'withdrawalExchangeID' => $rates['withdrawalRateId'],
                'outsideWithdrawalplatformID' => $in['outsideWithdrawalPlatformId'],
                'withdrawalRate' => $rates['withdrawalRate'],
            ]);
        } catch (\Throwable $e) {
            Upload::discard($file['path']);
            throw $e;
        }

        Response::ok([
            'depositId' => $id,
            'status' => 1,
            'statusLabel' => OrderService::label(1),
            'payAmount' => $in['payAmount'],
            'creditAmount' => $credit,
            'orderDate' => Clock::date(),
            'orderTime' => Clock::time(),
        ], 201);
    }
}
