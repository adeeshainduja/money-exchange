<?php
declare(strict_types=1);

namespace Web\Pages;

use Web\Api;

final class Rewards
{
    private static function login(): void
    {
        if (empty($_SESSION['tokens']['accessToken'])) {
            redirect('/login');
        }
    }

    public static function rewards(): never
    {
        self::login();
        $sum = Api::get('/rewards/summary');
        $hist = Api::get('/rewards/withdrawals');
        $banks = Api::get('/customers/me/bank-accounts');
        render('pages/rewards', [
            'title' => 'Star rewards',
            'nav' => 'rewards',
            's' => $sum->data,
            'history' => $hist->data,
            'banks' => $banks->data,
            'action' => '/rewards/redeem',
        ]);
    }

    /** Shared by customer and affiliate redemption: only the API path differs. */
    private static function doRedeem(string $apiBase, string $back): never
    {
        self::login();
        $amount = (int) ($_POST['amount'] ?? 0);
        $target = $_POST['target'] ?? 'xm';
        if ($target === 'bank') {
            $res = Api::post("$apiBase/bank", ['bankAccountId' => (int) ($_POST['bankAccountId'] ?? 0), 'amount' => $amount]);
        } else {
            $res = Api::post("$apiBase/xm", ['xmAccount' => trim((string) ($_POST['xmAccount'] ?? '')), 'amount' => $amount]);
        }
        flash($res->ok() ? 'success' : 'error', $res->ok() ? 'Redemption request submitted for approval.' : $res->describe());
        redirect($back);
    }

    public static function redeem(): never
    {
        self::doRedeem('/rewards/withdrawals', '/rewards');
    }

    public static function affiliateRedeem(): never
    {
        self::doRedeem('/affiliate/rewards/withdrawals', '/affiliate/dashboard');
    }

    public static function affiliate(): never
    {
        self::login();
        $res = Api::get('/affiliate');
        if (!empty($res->data['isAffiliate'])) {
            redirect('/affiliate/dashboard');
        }
        render('pages/affiliate-join', ['title' => 'Affiliate programme', 'nav' => 'affiliate', 'a' => $res->data]);
    }

    public static function join(): never
    {
        self::login();
        $res = Api::post('/affiliate', [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
        ]);
        flash($res->ok() ? 'success' : 'error', $res->ok() ? 'You are now an affiliate.' : $res->describe());
        redirect($res->ok() ? '/affiliate/dashboard' : '/affiliate');
    }

    public static function affiliateDashboard(): never
    {
        self::login();
        $link = Api::get('/affiliate');
        $res = Api::get('/affiliate/dashboard');
        if ($res->status === 403 && $res->code() === 'NOT_AFFILIATE') {
            redirect('/affiliate');
        }
        $banks = Api::get('/customers/me/bank-accounts');
        render('pages/affiliate-dashboard', [
            'title' => 'Affiliate dashboard',
            'nav' => 'affiliate',
            'a' => $link->data,
            'd' => $res->data,
            'banks' => $banks->data,
        ]);
    }

    public static function affiliateMembers(): never
    {
        self::login();
        $res = Api::get('/affiliate/members');
        if ($res->status === 403 && $res->code() === 'NOT_AFFILIATE') {
            redirect('/affiliate');
        }
        render('pages/affiliate-members', ['title' => 'Referred members', 'nav' => 'affiliate', 'members' => $res->data]);
    }
}
