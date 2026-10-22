<?php
declare(strict_types=1);

namespace Web\Pages;

use Web\Api;

final class Onboarding
{
    private static function needLogin(): void
    {
        if (empty($_SESSION['tokens']['accessToken'])) {
            redirect('/login');
        }
    }

    public static function detailsForm(): never
    {
        self::needLogin();
        $res = Api::get('/kyc/details');
        render('kyc/details', ['title' => 'Your details', 'd' => $res->data], 'onboard');
    }

    public static function saveDetails(): never
    {
        self::needLogin();
        $payload = [];
        foreach (['firstName', 'lastName', 'mobileNumber', 'nic', 'country', 'language', 'dateOfBirth', 'addressNo', 'street', 'cityTown', 'zipCode'] as $k) {
            $payload[$k] = trim((string) ($_POST[$k] ?? ''));
        }
        $res = Api::put('/kyc/details', $payload);
        if (!$res->ok()) {
            flash('error', $res->describe());
            redirect('/kyc');
        }
        redirect(step_url($res->data['nextStep']));
    }

    public static function documentsForm(): never
    {
        self::needLogin();
        $st = Api::get('/kyc/status');
        if (($st->data['registrationStage'] ?? 0) < 3) {
            redirect(step_url($st->data['nextStep'] ?? 'KYC_DETAILS'));
        }
        render('kyc/documents', ['title' => 'Verify your identity'], 'onboard');
    }

    public static function uploadDocuments(): never
    {
        self::needLogin();
        $res = Api::upload('/kyc/documents', [], ['front' => $_FILES['front'] ?? null, 'back' => $_FILES['back'] ?? null]);
        if (!$res->ok()) {
            flash('error', $res->describe());
            redirect('/kyc/documents');
        }
        flash('success', 'Documents received. We will review your account shortly.');
        redirect(step_url($res->data['nextStep']));
    }

    public static function pending(): never
    {
        self::needLogin();
        $st = Api::get('/kyc/status');
        if (!empty($st->data['approved'])) {
            redirect('/dashboard');
        }
        if (($st->data['registrationStage'] ?? 0) < 4) {
            redirect(step_url($st->data['nextStep'] ?? 'KYC_DETAILS'));
        }
        render('kyc/pending', ['title' => 'Awaiting approval'], 'onboard');
    }
}
