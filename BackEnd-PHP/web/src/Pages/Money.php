<?php
declare(strict_types=1);

namespace Web\Pages;

use Web\Api;

final class Money
{
    private static function login(): void
    {
        if (empty($_SESSION['tokens']['accessToken'])) {
            redirect('/login');
        }
    }

    public static function depositForm(): never
    {
        self::login();
        $res = Api::get('/deposits/form-options');
        render('pages/deposit', [
            'title' => 'Deposit',
            'nav' => 'deposit',
            'platforms' => $res->data['platforms'] ?? [],
            'banks' => $res->data['companyBanks'] ?? [],
        ]);
    }

    public static function deposit(): never
    {
        self::login();
        $fields = [
            'platformId' => (int) ($_POST['platformId'] ?? 0),
            'platformAccountNumber' => trim((string) ($_POST['platformAccountNumber'] ?? '')),
            'paymentMethodId' => (int) ($_POST['paymentMethodId'] ?? 0),
            'currencyId' => (int) ($_POST['currencyId'] ?? 0),
            'payAmount' => (string) ($_POST['payAmount'] ?? ''),
            'companyBankId' => (int) ($_POST['companyBankId'] ?? 0) ?: '',
            'outsideWithdrawalPlatformId' => trim((string) ($_POST['outsideWithdrawalPlatformId'] ?? '')),
        ];
        $res = Api::upload('/deposits', $fields, ['proof' => $_FILES['proof'] ?? null]);
        if (!$res->ok()) {
            keep_old($_POST);
            flash('error', $res->describe());
            redirect('/deposit');
        }
        flash('success', 'Deposit order #' . $res->data['depositId'] . ' submitted. We will process it shortly.');
        redirect('/orders');
    }

    public static function withdrawForm(): never
    {
        self::login();
        $res = Api::get('/withdrawals/form-options');
        render('pages/withdraw', [
            'title' => 'Withdraw',
            'nav' => 'withdraw',
            'platforms' => $res->data['platforms'] ?? [],
            'banks' => $res->data['bankAccounts'] ?? [],
        ]);
    }

    public static function withdraw(): never
    {
        self::login();
        $fields = [
            'platformId' => (int) ($_POST['platformId'] ?? 0),
            'platformAccountNumber' => trim((string) ($_POST['platformAccountNumber'] ?? '')),
            'paymentMethodId' => (int) ($_POST['paymentMethodId'] ?? 0),
            'currencyId' => (int) ($_POST['currencyId'] ?? 0),
            'amount' => (string) ($_POST['amount'] ?? ''),
            'bankAccountId' => (int) ($_POST['bankAccountId'] ?? 0) ?: '',
            'outsideDepositPlatformId' => trim((string) ($_POST['outsideDepositPlatformId'] ?? '')),
        ];
        $res = Api::upload('/withdrawals', $fields, ['proof' => $_FILES['proof'] ?? null]);
        if (!$res->ok()) {
            keep_old($_POST);
            flash('error', $res->describe());
            redirect('/withdraw');
        }
        flash('success', 'Withdrawal order #' . $res->data['withdrawalId'] . ' submitted. We will process it shortly.');
        redirect('/orders');
    }
}
