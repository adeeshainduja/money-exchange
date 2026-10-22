<?php
declare(strict_types=1);

namespace Web\Pages;

use Web\Api;

final class Account
{
    private static function login(): void
    {
        if (empty($_SESSION['tokens']['accessToken'])) {
            redirect('/login');
        }
    }

    public static function dashboard(): never
    {
        self::login();
        $dash = Api::get('/dashboard');
        $recent = Api::get('/orders/recent');
        $rewards = Api::get('/rewards/summary');
        render('pages/dashboard', [
            'title' => 'Dashboard',
            'nav' => 'dashboard',
            'dash' => $dash->data,
            'recent' => $recent->data,
            'rewards' => $rewards->data,
        ]);
    }

    public static function orders(): never
    {
        self::login();
        $q = array_filter([
            'type' => $_GET['type'] ?? '',
            'status' => $_GET['status'] ?? '',
            'from' => $_GET['from'] ?? '',
            'to' => $_GET['to'] ?? '',
            'page' => $_GET['page'] ?? 1,
            'pageSize' => 15,
        ], static fn($v) => $v !== '');
        $res = Api::get('/orders', $q);
        $ongoing = Api::get('/orders/ongoing');
        render('pages/orders', [
            'title' => 'My orders',
            'nav' => 'orders',
            'page' => $res->data,
            'ongoing' => $ongoing->data,
            'filters' => $_GET,
        ]);
    }

    public static function banks(): never
    {
        self::login();
        $res = Api::get('/customers/me/bank-accounts');
        render('pages/banks', ['title' => 'Bank accounts', 'nav' => 'banks', 'banks' => $res->data]);
    }

    public static function addBank(): never
    {
        self::login();
        $res = Api::post('/customers/me/bank-accounts', [
            'accountHolderName' => trim((string) ($_POST['accountHolderName'] ?? '')),
            'bankName' => trim((string) ($_POST['bankName'] ?? '')),
            'branchName' => trim((string) ($_POST['branchName'] ?? '')),
            'accountNumber' => trim((string) ($_POST['accountNumber'] ?? '')),
        ]);
        flash($res->ok() ? 'success' : 'error', $res->ok() ? 'Bank account saved.' : $res->describe());
        redirect($_POST['back'] ?? '/banks');
    }

    public static function deleteBank(): never
    {
        self::login();
        $id = (int) ($_POST['bankAccountId'] ?? 0);
        $res = Api::delete("/customers/me/bank-accounts/$id");
        flash($res->ok() ? 'success' : 'error', $res->ok() ? 'Bank account removed.' : $res->describe());
        redirect('/banks');
    }

    public static function platforms(): never
    {
        self::login();
        $res = Api::get('/trading-platforms');
        render('pages/platforms', ['title' => 'Trading platforms', 'nav' => 'platforms', 'platforms' => $res->data]);
    }

    public static function savePlatform(): never
    {
        self::login();
        $id = (int) ($_POST['platformId'] ?? 0);
        $res = Api::put("/trading-platforms/$id/my-account", ['accountName' => trim((string) ($_POST['accountName'] ?? ''))]);
        flash($res->ok() ? 'success' : 'error', $res->ok() ? 'Platform account saved.' : $res->describe());
        redirect('/platforms');
    }

    public static function profile(): never
    {
        self::login();
        $res = Api::get('/customers/me');
        render('pages/profile', ['title' => 'My profile', 'nav' => 'profile', 'p' => $res->data]);
    }

    public static function terms(): never
    {
        $res = Api::get('/content/terms', [], false);
        render('pages/terms', ['title' => 'Terms & conditions', 'nav' => '', 'html' => $res->data['html'] ?? ''], user() ? 'app' : 'guest');
    }
}
