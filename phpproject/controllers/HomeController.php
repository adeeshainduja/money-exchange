<?php
namespace Controllers;

use Core\Controller;
use Core\Database;
use Core\Auth;
use Models\Customer;
use Models\DepositOrder;
use Models\WithdrawOrder;
use Models\CustomerBank;
use Models\TradePartner;
use Models\StarReward;
use PDO;

class HomeController extends Controller {

    public function landing(): void {
        $this->render('home/landing', [], 'landing');
    }

    public function index(): void {
        $customerId = Auth::id();
        $user = Auth::user();

        $totalDepositsLKR = DepositOrder::totalCompletedLKR($customerId);
        $totalWithdrawalsLKR = WithdrawOrder::totalCompletedLKR($customerId);
        $depositCount = DepositOrder::countCompleted($customerId);
        $withdrawCount = WithdrawOrder::countCompleted($customerId);
        $netBalanceLKR = $totalDepositsLKR - $totalWithdrawalsLKR;
        $availableStars = StarReward::getCustomerAvailableStars($customerId);

        $this->render('home/dashboard', [
            'user'                => $user,
            'totalDepositsLKR'    => $totalDepositsLKR,
            'totalWithdrawalsLKR' => $totalWithdrawalsLKR,
            'depositCount'        => $depositCount,
            'withdrawCount'       => $withdrawCount,
            'netBalanceLKR'       => $netBalanceLKR,
            'availableStars'      => $availableStars,
        ], 'main');
    }

    public function pending(): void {
        $customerId = Auth::id();
        $user = Auth::user();

        if ($user && (int)$user['customer_position'] === 2) {
            $this->redirect('/home/dashboard');
            return;
        }

        $this->render('home/pending', ['user' => $user], 'none');
    }

    public function tradingPlatforms(): void {
        $customerId = Auth::id();
        $platforms = TradePartner::all('tpart_id ASC');

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT trading_platform_id, platform_name FROM customer_platform_data WHERE customer_id = ?");
        $stmt->execute([$customerId]);
        $platformData = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $this->render('home/trading_platforms', [
            'platforms'    => $platforms,
            'platformData' => $platformData
        ], 'main');
    }

    public function updatePlatformData(): void {
        $customerId = Auth::id();
        $platformId = (int)($_POST['trading_platform_id'] ?? 0);
        $platformName = trim($_POST['platform_name'] ?? '');

        if (!$platformId) {
            $this->json(['success' => false, 'error' => 'Invalid trading platform selected.'], 400);
            return;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO customer_platform_data (customer_id, trading_platform_id, platform_name)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE platform_name = VALUES(platform_name)
        ");
        $stmt->execute([$customerId, $platformId, $platformName]);

        $this->json(['success' => true, 'message' => 'Platform details updated successfully.']);
    }

    public function banks(): void {
        $customerId = Auth::id();
        $banks = CustomerBank::getActiveByCustomer($customerId);

        $this->render('home/banks', [
            'banks' => $banks
        ], 'main');
    }

    public function saveBank(): void {
        $customerId = Auth::id();

        $bankHolderName = trim($_POST['bankHolderName'] ?? '');
        $bankName = trim($_POST['bankName'] ?? '');
        $branchName = trim($_POST['branchName'] ?? '');
        $bankAccountNumber = trim($_POST['bankAccountNumber'] ?? '');

        if (empty($bankHolderName) || empty($bankName) || empty($branchName) || empty($bankAccountNumber)) {
            $_SESSION['flash_error'] = 'All bank account details are required.';
            $this->redirect('/home/banks');
            return;
        }

        CustomerBank::insert([
            'customer_id'    => $customerId,
            'bank_username'  => $bankHolderName,
            'bank_name'      => $bankName,
            'branch_name'    => $branchName,
            'account_number' => $bankAccountNumber,
            'is_visible'     => 1,
        ]);

        $_SESSION['flash_success'] = 'Bank account saved successfully.';
        $this->redirect('/home/banks');
    }

    public function deleteBank(): void {
        $customerId = Auth::id();
        $bankId = (int)($_POST['bank_id'] ?? 0);

        if (!$bankId) {
            $this->json(['success' => false, 'error' => 'Invalid bank account ID.'], 400);
            return;
        }

        $success = CustomerBank::softDelete($bankId, $customerId);
        $this->json(['success' => $success]);
    }

    public function profile(): void {
        $user = Auth::user();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $fname = trim($_POST['fname'] ?? '');
            $lname = trim($_POST['lname'] ?? '');
            $mobile = trim($_POST['mobile_number'] ?? '');
            $altMobile = trim($_POST['alt_mobile_number'] ?? '');
            $nic = trim($_POST['nic'] ?? '');
            $addressNo = trim($_POST['address_no'] ?? '');
            $street = trim($_POST['street'] ?? '');
            $city = trim($_POST['city_town'] ?? '');
            $zip = trim($_POST['zipcode'] ?? '');

            Customer::update($user['customer_id'], [
                'fname'             => $fname,
                'lname'             => $lname,
                'mobile_number'     => $mobile,
                'alt_mobile_number' => $altMobile,
                'nic'               => $nic,
                'address_no'        => $addressNo,
                'street'            => $street,
                'city_town'         => $city,
                'zipcode'           => $zip,
            ]);

            $_SESSION['flash_success'] = 'Profile updated successfully.';
            $this->redirect('/home/profile');
            return;
        }

        $this->render('home/profile', ['user' => $user], 'main');
    }

    public function help(): void {
        $this->render('home/help', [], 'main');
    }
}
