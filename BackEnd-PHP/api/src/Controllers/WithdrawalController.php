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
 * Withdrawal: the customer withdraws `amount` (platform currency) and is paid
 * `payoutAmount` = amount * withdrawalRate / depositRate in the chosen payment method's currency
 * (LKR for the base bank pair). Stored as withamountcurr and withdrawAmountLKR.
 */
final class WithdrawalController
{
    public function formOptions(Request $r): array
    {
        $platforms = Db::all(
            'SELECT t.tpartID, t.tpartName, t.tpartImage, t.TradePatnerName, t.isDeposit, t.isWithdrawal,
                    t.depoMinLimit, t.depoMaxLimit, t.WithMinLimit, t.WithMaxLimit, p.PlatformName
             FROM tradePartners t
             LEFT JOIN customerPlatformData p ON p.TradingplatformID = t.tpartID AND p.customerID = ?
             WHERE t.isActive = 1 AND t.isWithdrawal = 1 ORDER BY t.tpartID',
            [$r->user['customerID']]
        );
        return [
            'bankAccounts' => (new CustomerController())->banks($r),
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
            'amount' => 'required|num|min:0.01',
            'bankAccountId' => 'int',
            'outsideDepositPlatformId' => 'max:100',
        ]);

        $platform = Db::row('SELECT tpartID, WithMinLimit, WithMaxLimit FROM tradePartners WHERE tpartID = ? AND isActive = 1 AND isWithdrawal = 1', [$in['platformId']]);
        if (!$platform) {
            throw ApiException::validation(['platformId' => 'This platform is not available for withdrawals']);
        }
        if (!RateService::optionExists($in['platformId'], 1, $in['paymentMethodId'], $in['currencyId'])
            && !RateService::optionExists($in['platformId'], 2, $in['paymentMethodId'], $in['currencyId'])) {
            throw ApiException::validation(['paymentMethodId' => 'This payment method / currency is not available']);
        }

        $isBase = $in['paymentMethodId'] === RateService::BASE_PAYMENT_METHOD && $in['currencyId'] === RateService::BASE_CURRENCY;
        $isBank = $in['paymentMethodId'] === RateService::BASE_PAYMENT_METHOD;
        $bankId = null;
        $outside = null;
        if ($isBank) {
            $bankId = $in['bankAccountId'];
            if (!$bankId || !Db::val('SELECT COUNT(*) FROM customerbankData WHERE custBankID = ? AND customerID = ? AND isVisible = 1', [$bankId, $r->user['customerID']])) {
                throw ApiException::validation(['bankAccountId' => 'Select one of your bank accounts']);
            }
        } else {
            $outside = $in['outsideDepositPlatformId'];
            if (!$outside) {
                throw ApiException::validation(['outsideDepositPlatformId' => 'Enter your account on the payout platform']);
            }
        }

        if ($platform['WithMinLimit'] !== null && $in['amount'] < $platform['WithMinLimit']) {
            throw new ApiException('LIMIT_EXCEEDED', 'Minimum withdrawal amount is ' . $platform['WithMinLimit'], 400, ['amount' => 'Below the minimum']);
        }
        if ($platform['WithMaxLimit'] !== null && $in['amount'] > $platform['WithMaxLimit']) {
            throw new ApiException('LIMIT_EXCEEDED', 'Maximum withdrawal amount is ' . $platform['WithMaxLimit'], 400, ['amount' => 'Above the maximum']);
        }

        $rates = RateService::forWithdrawal($in['platformId'], $in['paymentMethodId'], $in['currencyId']);
        $payout = RateService::convert($in['amount'], $rates['withdrawalRate'], $rates['depositRate']);

        $file = Upload::save($r->file('proof'), 'withdrawal', 'proof');
        try {
            $id = Db::insert('withdrawOrder', [
                'customerID' => $r->user['customerID'],
                'withtradePartnerID' => $in['platformId'],
                'withPaymentMethodID' => $in['paymentMethodId'],
                'currencyID' => $in['currencyId'],
                'withamountcurr' => $in['amount'],
                'xmaccountNumber' => $in['platformAccountNumber'],
                'withdrawAmountLKR' => $payout,
                'fileupload' => $file['path'],
                'withdrawalcurrencyRate' => $rates['withdrawalRate'],
                'exchangerRateID' => $rates['withdrawalRateId'],
                'bankID' => $bankId,
                'orderStatus' => 1,
                'withorderdate' => Clock::date(),
                'withordertime' => Clock::time(),
                'outsidedepsitPlatformiD' => $outside,
                'depositeRate' => $isBase ? null : $rates['depositRate'],
                'depositRateExchangeID' => $isBase ? null : $rates['depositRateId'],
            ]);
        } catch (\Throwable $e) {
            Upload::discard($file['path']);
            throw $e;
        }

        Response::ok([
            'withdrawalId' => $id,
            'status' => 1,
            'statusLabel' => OrderService::label(1),
            'amount' => $in['amount'],
            'payoutAmount' => $payout,
            'orderDate' => Clock::date(),
            'orderTime' => Clock::time(),
        ], 201);
    }
}
