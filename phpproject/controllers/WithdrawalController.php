<?php
namespace Controllers;

use Core\Controller;
use Core\Database;
use Core\Auth;
use Core\Validator;
use Models\TradePartner;
use Models\CustomerBank;
use Models\ExchangeRate;
use Models\WithdrawOrder;
use PDO;

class WithdrawalController extends Controller {

    public function index(): void {
        $customerId = Auth::id();
        $partners = TradePartner::getActiveWithdrawals();
        $customerBanks = CustomerBank::getActiveByCustomer($customerId);

        // Saved XM account number
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT platform_name FROM customer_platform_data WHERE customer_id = ? AND trading_platform_id = 1 LIMIT 1");
        $stmt->execute([$customerId]);
        $userPlatformId = $stmt->fetchColumn() ?: '';

        $baseRate = ExchangeRate::getBaseWithdrawalRate(1);

        $this->render('withdrawal/index', [
            'partners'       => $partners,
            'customerBanks'  => $customerBanks,
            'userPlatformId' => $userPlatformId,
            'baseRate'       => $baseRate
        ], 'main');
    }

    public function create(): void {
        $customerId = Auth::id();

        $platformId   = (int)($_POST['with_trade_partner_id'] ?? 1);
        $paymentMethod= (int)($_POST['with_payment_method_id'] ?? 200);
        $currencyId   = (int)($_POST['currency_id'] ?? 20);
        $bankId       = (int)($_POST['bank_id'] ?? 0);
        $accountNumber= trim($_POST['xm_account_number'] ?? '');
        $amountUSD    = (float)($_POST['with_amount_curr'] ?? 0);
        $rate         = (float)($_POST['with_rate'] ?? 300);

        if (!$bankId || $amountUSD <= 0 || empty($accountNumber)) {
            $_SESSION['flash_error'] = 'Please fill in all required fields and select a bank account.';
            $this->redirect('/withdrawal');
            return;
        }

        $validator = new Validator();
        $fileError = $validator->validateFile($_FILES['file_upload'] ?? []);
        if ($fileError) {
            $_SESSION['flash_error'] = $fileError;
            $this->redirect('/withdrawal');
            return;
        }

        $targetDir = __DIR__ . '/../public/uploads/withdrawals/';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $ext = strtolower(pathinfo($_FILES['file_upload']['name'], PATHINFO_EXTENSION));
        $fileName = date('YmdHisv') . '_balance.' . $ext;
        $destPath = $targetDir . $fileName;

        if (!move_uploaded_file($_FILES['file_upload']['tmp_name'], $destPath)) {
            $_SESSION['flash_error'] = 'Failed to upload balance proof screenshot.';
            $this->redirect('/withdrawal');
            return;
        }

        $amountLKR = round($amountUSD * $rate, 2);

        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO withdraw_orders 
            (customer_id, with_trade_partner_id, with_payment_method_id, currency_id, with_amount_curr,
             xm_account_number, withdraw_amount_lkr, file_upload, withdrawal_currency_rate,
             exchange_rate_id, bank_id, order_status, with_order_date, with_order_time)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 2, ?, 1, CURDATE(), CURTIME())
        ");

        $stmt->execute([
            $customerId,
            $platformId,
            $paymentMethod,
            $currencyId,
            $amountUSD,
            $accountNumber,
            $amountLKR,
            '/uploads/withdrawals/' . $fileName,
            $rate,
            $bankId
        ]);

        $newWithdrawalId = $db->lastInsertId();
        $this->redirect('/withdrawal/success/' . $newWithdrawalId);
    }

    public function success(array $params): void {
        $customerId = Auth::id();
        $wdrId = (int)($params['id'] ?? 0);

        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT wo.*, tp.tpart_name, cb.bank_name, cb.account_number, cb.bank_username
            FROM withdraw_orders wo
            LEFT JOIN trade_partners tp ON wo.with_trade_partner_id = tp.tpart_id
            LEFT JOIN customer_banks cb ON wo.bank_id = cb.cust_bank_id
            WHERE wo.withdrawal_id = ? AND wo.customer_id = ?
            LIMIT 1
        ");
        $stmt->execute([$wdrId, $customerId]);
        $order = $stmt->fetch();

        if (!$order) {
            $this->redirect('/track-order');
            return;
        }

        $this->render('withdrawal/success', [
            'order' => $order,
            'bank'  => [
                'bank_name' => $order['bank_name'],
                'account_number' => $order['account_number']
            ]
        ], 'main');
    }

    public function getCustomerBanks(): void {
        $customerId = Auth::id();
        $banks = CustomerBank::getActiveByCustomer($customerId);
        $this->json($banks);
    }

    public function getRate(): void {
        $platformId = (int)($_GET['tradingPlatformId'] ?? 1);
        $rate = ExchangeRate::getBaseWithdrawalRate($platformId);
        $this->json(['rate' => $rate]);
    }
}
