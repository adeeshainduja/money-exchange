<?php
namespace Controllers;

use Core\Controller;
use Core\Database;
use Models\Customer;
use Models\DepositOrder;
use Models\WithdrawOrder;
use Models\TradePartner;
use Models\CustomerBank;
use Models\ExchangeRate;
use Models\StarReward;
use Models\Affiliate;
use PDO;

class ApiController extends Controller {

    /**
     * Authenticate bearer token from Authorization header
     */
    private function authenticateApiUser(): ?array {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (!preg_match('/Bearer\s(\S+)/', $header, $matches)) {
            $this->apiResponse(false, 'Unauthorized. Missing or invalid Bearer token.', null, 401);
            return null;
        }

        $tokenHash = hash('sha256', $matches[1]);
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT pat.*, rc.* 
            FROM personal_access_tokens pat
            JOIN reg_customers rc ON pat.tokenable_id = rc.customer_id
            WHERE pat.token = ? AND (pat.expires_at IS NULL OR pat.expires_at > NOW())
            LIMIT 1
        ");
        $stmt->execute([$tokenHash]);
        $user = $stmt->fetch();

        if (!$user) {
            $this->apiResponse(false, 'Unauthorized. Invalid or expired token.', null, 401);
            return null;
        }

        return $user;
    }

    public function login(): void {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';

        if (empty($email) || empty($password)) {
            $this->apiResponse(false, 'Validation failed.', null, 422, ['email' => ['Email and password are required.']]);
            return;
        }

        $customer = Customer::findByEmail($email);
        if (!$customer || !password_verify($password, $customer['password'])) {
            $this->apiResponse(false, 'Invalid credentials.', null, 401);
            return;
        }

        // Generate Bearer token
        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);

        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO personal_access_tokens (tokenable_id, name, token, created_at, expires_at)
            VALUES (?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY))
        ");
        $stmt->execute([$customer['customer_id'], 'Mobile-Device', $tokenHash]);

        $this->apiResponse(true, 'Authenticated successfully.', [
            'access_token'       => $plainToken,
            'token_type'         => 'Bearer',
            'customer_id'        => (int)$customer['customer_id'],
            'fname'              => $customer['fname'],
            'lname'              => $customer['lname'],
            'email'              => $customer['email'],
            'registration_stage' => (int)$customer['registration_stage'],
            'customer_position'  => (int)$customer['customer_position'],
        ]);
    }

    public function dashboard(): void {
        $user = $this->authenticateApiUser();
        $customerId = (int)$user['customer_id'];

        $totalDeposits = DepositOrder::totalCompletedLKR($customerId);
        $totalWithdrawals = WithdrawOrder::totalCompletedLKR($customerId);
        $depositCount = DepositOrder::countCompleted($customerId);
        $withdrawCount = WithdrawOrder::countCompleted($customerId);
        $availableStars = StarReward::getCustomerAvailableStars($customerId);

        $this->apiResponse(true, 'Dashboard data retrieved.', [
            'total_deposits_lkr'    => $totalDeposits,
            'total_withdrawals_lkr' => $totalWithdrawals,
            'net_balance_lkr'       => ($totalDeposits - $totalWithdrawals),
            'completed_deposits'    => $depositCount,
            'completed_withdrawals' => $withdrawCount,
            'star_rewards_balance'  => $availableStars,
        ]);
    }

    public function platforms(): void {
        $user = $this->authenticateApiUser();
        $customerId = (int)$user['customer_id'];

        $partners = TradePartner::all('tpart_id ASC');
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT trading_platform_id, platform_name FROM customer_platform_data WHERE customer_id = ?");
        $stmt->execute([$customerId]);
        $saved = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $result = [];
        foreach ($partners as $p) {
            $pid = (int)$p['tpart_id'];
            $result[] = [
                'platform_id'   => $pid,
                'platform_name' => $p['tpart_name'],
                'full_name'     => $p['trade_partner_name'],
                'user_account'  => $saved[$pid] ?? '',
                'min_limit'     => (float)$p['depo_min_limit'],
                'max_limit'     => (float)$p['depo_max_limit']
            ];
        }

        $this->apiResponse(true, 'Trading platforms retrieved.', $result);
    }

    public function rates(): void {
        $platformId = (int)($_GET['platform_id'] ?? 1);
        $depoRate = ExchangeRate::getBaseDepositRate($platformId);
        $withRate = ExchangeRate::getBaseWithdrawalRate($platformId);

        $this->apiResponse(true, 'Live rates retrieved.', [
            'platform_id'      => $platformId,
            'deposit_rate'     => $depoRate,
            'withdrawal_rate'  => $withRate,
            'base_currency'    => 'USD',
            'quote_currency'   => 'LKR',
            'timestamp'        => date('c')
        ]);
    }

    public function ongoingOrders(): void {
        $user = $this->authenticateApiUser();
        $customerId = (int)$user['customer_id'];

        $deposits = DepositOrder::getCustomerOngoing($customerId);
        $withdrawals = WithdrawOrder::getCustomerOngoing($customerId);

        $this->apiResponse(true, 'Ongoing orders retrieved.', [
            'deposits'    => $deposits,
            'withdrawals' => $withdrawals
        ]);
    }

    public function orderHistory(): void {
        $user = $this->authenticateApiUser();
        $customerId = (int)$user['customer_id'];

        $deposits = DepositOrder::getCustomerHistory($customerId, 50);
        $withdrawals = WithdrawOrder::getCustomerHistory($customerId, 50);

        $this->apiResponse(true, 'Order history retrieved.', [
            'deposits'    => $deposits,
            'withdrawals' => $withdrawals
        ]);
    }

    public function starBalance(): void {
        $user = $this->authenticateApiUser();
        $customerId = (int)$user['customer_id'];

        $stars = StarReward::getCustomerAvailableStars($customerId);
        $tiers = StarReward::getTiers();

        $this->apiResponse(true, 'Star rewards balance retrieved.', [
            'available_stars' => $stars,
            'tiers'           => $tiers,
            'can_redeem_5k'   => ($stars >= 5000),
            'can_redeem_10k'  => ($stars >= 10000)
        ]);
    }

    public function affiliateOverview(): void {
        $user = $this->authenticateApiUser();
        $customerId = (int)$user['customer_id'];

        $aff = Affiliate::findByCustomerId($customerId);
        if (!$aff) {
            $this->apiResponse(true, 'Affiliate program not joined.', ['is_affiliate' => false]);
            return;
        }

        $refId = (int)$aff['refer_mgt_id'];
        $clicks = Affiliate::getLinkClickCount($refId);
        $members = Affiliate::getDownlineMembers($refId);
        $points = Affiliate::getAffiliateAvailablePoints($refId);

        $this->apiResponse(true, 'Affiliate overview retrieved.', [
            'is_affiliate'     => true,
            'referral_code'    => $refId,
            'referral_url'     => "/auth/rf?r=" . $refId,
            'total_clicks'     => $clicks,
            'downline_count'   => count($members),
            'commission_points'=> $points,
            'members'          => $members
        ]);
    }
}
