<?php
namespace Controllers;

use Core\Controller;
use Core\Database;
use Core\Auth;
use Models\StarReward;
use Models\CustomerBank;
use Models\ExchangeRate;
use PDO;

class StarController extends Controller {

    public function index(): void {
        $customerId = Auth::id();

        $availableStars = StarReward::getCustomerAvailableStars($customerId);
        $redemptions = StarReward::getRedemptionHistory($customerId);
        $banks = CustomerBank::getActiveByCustomer($customerId);

        // Get saved XM account
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT platform_name FROM customer_platform_data WHERE customer_id = ? AND trading_platform_id = 1 LIMIT 1");
        $stmt->execute([$customerId]);
        $xmAccountId = $stmt->fetchColumn() ?: '';

        $this->render('star/index', [
            'availableStars' => $availableStars,
            'redemptions'    => $redemptions,
            'banks'          => $banks,
            'xmAccountId'    => $xmAccountId,
        ], 'main');
    }

    public function redeem(): void {
        $customerId = Auth::id();
        $availableStars = StarReward::getCustomerAvailableStars($customerId);

        $milestone = (int)($_POST['milestone'] ?? 5000);
        $payoutType = $_POST['payout_type'] ?? 'xm';
        $xmAccount = trim($_POST['xm_account'] ?? '');
        $bankId = !empty($_POST['bank_id']) ? (int)$_POST['bank_id'] : null;

        if ($availableStars < $milestone) {
            $_SESSION['flash_error'] = 'Insufficient Star points balance to redeem this tier.';
            $this->redirect('/star');
            return;
        }

        $dollarAmount = ($milestone >= 10000) ? 40.00 : 20.00;
        $usdRate = ExchangeRate::getBaseWithdrawalRate(1);
        $lkrAmount = round($dollarAmount * $usdRate, 2);

        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO star_withdrawals 
            (customer_id, with_date, with_time, with_amount, that_day_balance, is_approved, status, customer_bank_id, xm_account, amount_dollar, amount_lkr)
            VALUES (?, CURDATE(), CURTIME(), ?, ?, 0, 1, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $customerId,
            $milestone,
            $availableStars,
            ($payoutType === 'bank') ? $bankId : null,
            ($payoutType === 'xm') ? $xmAccount : null,
            $dollarAmount,
            $lkrAmount
        ]);

        $_SESSION['flash_success'] = 'Star redemption request submitted successfully! Points have been queued for payout.';
        $this->redirect('/star');
    }
}
