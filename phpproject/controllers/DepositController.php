<?php
namespace Controllers;

use Core\Controller;
use Core\Database;
use Core\Auth;
use Core\Validator;
use Models\TradePartner;
use Models\CompanyBank;
use Models\ExchangeRate;
use Models\DepositOrder;
use PDO;

class DepositController extends Controller {

    public function index(): void {
        $partners = TradePartner::getActiveDeposits();
        $this->render('deposit/index', [
            'partners' => $partners
        ], 'main');
    }

    public function create(): void {
        $customerId = Auth::id();
        $platformId = (int)($_GET['platform'] ?? 1);
        $platform = TradePartner::find($platformId) ?: TradePartner::find(1);

        // Get saved platform account number
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT platform_name FROM customer_platform_data WHERE customer_id = ? AND trading_platform_id = ? LIMIT 1");
        $stmt->execute([$customerId, $platformId]);
        $userPlatformId = $stmt->fetchColumn() ?: '';

        // Live base deposit rate
        $baseRate = ExchangeRate::getBaseDepositRate($platformId);

        $this->render('deposit/create', [
            'platform'       => $platform,
            'userPlatformId' => $userPlatformId,
            'baseRate'       => $baseRate,
            'exchangeRateId' => 1
        ], 'main');
    }

    public function step2(): void {
        $_SESSION['deposit_step1'] = [
            'depotradepatnerID'      => (int)($_POST['depotradepatnerID'] ?? 1),
            'depositPaymentOption'   => (int)($_POST['depositPaymentOption'] ?? 100),
            'depositCurrency'        => (int)($_POST['depositCurrency'] ?? 10),
            'depositAmountLKR'       => (float)($_POST['depositAmountLKR'] ?? 0),
            'depositAmountcurrency'  => (float)($_POST['depositAmountcurrency'] ?? 0),
            'xmAccountNumber'        => trim($_POST['xmAccountNumber'] ?? ''),
            'depositCurrencyRate'    => (float)($_POST['depositCurrencyRate'] ?? 310),
            'exchangerRateID'        => (int)($_POST['exchangerRateID'] ?? 1),
        ];

        $this->redirect('/deposit/bank');
    }

    public function bank(): void {
        $step1 = $_SESSION['deposit_step1'] ?? null;
        if (!$step1) {
            $this->redirect('/deposit');
            return;
        }

        $platform = TradePartner::find($step1['depotradepatnerID']);
        $db = Database::getConnection();
        $companyBanks = $db->query("SELECT * FROM company_banks WHERE is_active = 1 ORDER BY com_bank_id ASC")->fetchAll();

        $this->render('deposit/select_bank', [
            'step1'        => $step1,
            'platform'     => $platform,
            'companyBanks' => $companyBanks
        ], 'main');
    }

    public function step3(): void {
        if (empty($_SESSION['deposit_step1'])) {
            $this->redirect('/deposit');
            return;
        }

        $_SESSION['deposit_bank_id'] = (int)($_POST['depositBankID'] ?? 1);
        $this->redirect('/deposit/review');
    }

    public function review(): void {
        $step1 = $_SESSION['deposit_step1'] ?? null;
        $bankId = $_SESSION['deposit_bank_id'] ?? null;

        if (!$step1 || !$bankId) {
            $this->redirect('/deposit');
            return;
        }

        $platform = TradePartner::find($step1['depotradepatnerID']);
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM company_banks WHERE com_bank_id = ? LIMIT 1");
        $stmt->execute([$bankId]);
        $selectedBank = $stmt->fetch();

        $this->render('deposit/review', [
            'step1'        => $step1,
            'platform'     => $platform,
            'selectedBank' => $selectedBank
        ], 'main');
    }

    public function submit(): void {
        $customerId = Auth::id();
        $step1 = $_SESSION['deposit_step1'] ?? null;
        $bankId = $_SESSION['deposit_bank_id'] ?? null;

        if (!$step1) {
            $this->redirect('/deposit');
            return;
        }

        $validator = new Validator();
        $fileError = $validator->validateFile($_FILES['customFile2'] ?? []);
        if ($fileError) {
            $_SESSION['flash_error'] = $fileError;
            $this->redirect('/deposit/review');
            return;
        }

        $targetDir = __DIR__ . '/../public/uploads/deposits/';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $ext = strtolower(pathinfo($_FILES['customFile2']['name'], PATHINFO_EXTENSION));
        $fileName = date('YmdHisv') . '_slip.' . $ext;
        $destPath = $targetDir . $fileName;

        if (!move_uploaded_file($_FILES['customFile2']['tmp_name'], $destPath)) {
            $_SESSION['flash_error'] = 'Failed to upload payment slip. Please try again.';
            $this->redirect('/deposit/review');
            return;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO deposit_orders 
            (customer_id, depo_trade_partner_id, deposit_payment_option, deposit_currency, deposit_amount_currency,
             xm_account_number, deposit_amount_lkr, deposit_bank_id, deposit_file, deposit_currency_rate,
             current_status, exchange_rate_id, order_date, order_time)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '1', ?, CURDATE(), CURTIME())
        ");

        $stmt->execute([
            $customerId,
            $step1['depotradepatnerID'],
            $step1['depositPaymentOption'],
            $step1['depositCurrency'],
            $step1['depositAmountcurrency'],
            $step1['xmAccountNumber'],
            $step1['depositAmountLKR'],
            $bankId,
            '/uploads/deposits/' . $fileName,
            $step1['depositCurrencyRate'],
            $step1['exchangerRateID']
        ]);

        $newDepositId = $db->lastInsertId();

        // Clear session deposit wizard data
        unset($_SESSION['deposit_step1'], $_SESSION['deposit_bank_id']);

        $this->redirect('/deposit/success/' . $newDepositId);
    }

    public function success(array $params): void {
        $customerId = Auth::id();
        $depositId = (int)($params['id'] ?? 0);

        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT do.*, tp.tpart_name, cb.com_bank_name, cb.com_bank_account_no
            FROM deposit_orders do
            LEFT JOIN trade_partners tp ON do.depo_trade_partner_id = tp.tpart_id
            LEFT JOIN company_banks cb ON do.deposit_bank_id = cb.com_bank_id
            WHERE do.deposit_id = ? AND do.customer_id = ?
            LIMIT 1
        ");
        $stmt->execute([$depositId, $customerId]);
        $order = $stmt->fetch();

        if (!$order) {
            $this->redirect('/track-order');
            return;
        }

        $this->render('deposit/success', ['order' => $order], 'main');
    }

    public function getLimits(): void {
        $tradingId = (int)($_GET['tradingID'] ?? 1);
        $partner = TradePartner::find($tradingId);
        if ($partner) {
            $this->json([
                'minLimit' => (float)$partner['depo_min_limit'],
                'maxLimit' => (float)$partner['depo_max_limit']
            ]);
        } else {
            $this->json(['minLimit' => 1500.0, 'maxLimit' => 5000000.0]);
        }
    }

    public function getExchangeRates(): void {
        $platformId = (int)($_GET['tradingPlatformId'] ?? 1);
        $type       = (int)($_GET['typeOfExchange'] ?? 1);
        $payOption  = (int)($_GET['getpayOption'] ?? 100);
        $currencyId = (int)($_GET['currencyId'] ?? 10);

        $depoRate = ExchangeRate::getBaseDepositRate($platformId);
        $withRate = ExchangeRate::getBaseWithdrawalRate($platformId);

        $this->json([
            'DepositExchangeRates'    => (string)$depoRate,
            'WithdrawalExchangeRates' => (string)$withRate,
            'exchangeRateIDDD'        => 1,
            'withexchangeRateIDDD'    => 2
        ]);
    }
}
