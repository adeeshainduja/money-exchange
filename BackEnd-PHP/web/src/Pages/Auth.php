<?php
declare(strict_types=1);

namespace Web\Pages;

use Web\Api;

final class Auth
{
    public static function home(): never
    {
        redirect(user() ? '/dashboard' : '/login');
    }

    private static function guestOnly(): void
    {
        if (!empty($_SESSION['tokens']['accessToken']) && user()) {
            redirect(step_url($_SESSION['user']['nextStep'] ?? 'DASHBOARD'));
        }
    }

    public static function loginForm(): never
    {
        self::guestOnly();
        $banner = Api::get('/content/login-banner', [], false);
        render('auth/login', ['title' => 'Sign in', 'banner' => $banner->data['imageUrl'] ?? null], 'guest');
    }

    public static function login(): never
    {
        $res = Api::post('/auth/login', [
            'email' => trim((string) ($_POST['email'] ?? '')),
            'password' => (string) ($_POST['password'] ?? ''),
        ], false);

        if (!$res->ok()) {
            keep_old($_POST);
            flash('error', $res->status === 429 ? $res->message() : $res->describe());
            redirect('/login');
        }
        session_regenerate_id(true);
        Api::storeTokens($res->data);
        $_SESSION['user'] = $res->data['customer'] + ['nextStep' => $res->data['nextStep'], 'email' => trim((string) $_POST['email'])];
        self::loadName();
        redirect(step_url($res->data['nextStep']));
    }

    /** Caches the display name for the sidebar. */
    private static function loadName(): void
    {
        $me = Api::get('/customers/me', [], false);
        if ($me->ok()) {
            $_SESSION['user']['firstName'] = $me->data['firstName'] ?? null;
            $_SESSION['user']['lastName'] = $me->data['lastName'] ?? null;
        }
    }

    public static function registerForm(): never
    {
        self::guestOnly();
        $ref = (int) ($_GET['r'] ?? 0);
        if ($ref > 0 && ($_SESSION['ref'] ?? 0) !== $ref) {
            $_SESSION['ref'] = $ref;
            Api::get("/referrals/$ref/click", [], false); // counts the link click, ignores failures
        }
        render('auth/register', ['title' => 'Create account', 'siteKey' => env('RECAPTCHA_SITE_KEY')], 'guest');
    }

    public static function register(): never
    {
        keep_old($_POST);
        $pw = (string) ($_POST['password'] ?? '');
        if ($pw !== (string) ($_POST['confirm'] ?? '')) {
            flash('error', 'Passwords do not match.');
            redirect('/register');
        }
        $res = Api::post('/auth/register', [
            'firstName' => trim((string) ($_POST['firstName'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'password' => $pw,
            'agreeToTerms' => isset($_POST['agree']),
            'referralId' => $_SESSION['ref'] ?? null,
            'captchaToken' => $_POST['g-recaptcha-response'] ?? null,
        ], false);
        if (!$res->ok()) {
            flash('error', $res->describe());
            redirect('/register');
        }
        forget_old();
        session_regenerate_id(true);
        Api::storeTokens($res->data);
        $_SESSION['user'] = ['customerId' => $res->data['customerId'], 'registrationStage' => 1, 'nextStep' => 'VERIFY_EMAIL', 'email' => trim((string) $_POST['email'])];
        flash('success', 'Account created. Enter the verification code we emailed you.');
        redirect('/verify-email');
    }

    public static function verifyForm(): never
    {
        render('auth/verify', ['title' => 'Verify email', 'email' => $_SESSION['user']['email'] ?? ($_GET['email'] ?? '')], 'guest');
    }

    public static function verify(): never
    {
        $email = trim((string) ($_POST['email'] ?? ''));
        $res = Api::post('/auth/verify-email', ['email' => $email, 'code' => trim((string) ($_POST['code'] ?? ''))], false);
        if (!$res->ok()) {
            flash('error', $res->describe());
            redirect('/verify-email?email=' . urlencode($email));
        }
        Api::storeTokens($res->data);
        $_SESSION['user'] = ['registrationStage' => $res->data['registrationStage'], 'nextStep' => $res->data['nextStep'], 'email' => $email];
        flash('success', 'Email verified.');
        redirect(step_url($res->data['nextStep']));
    }

    public static function resendVerification(): never
    {
        $email = trim((string) ($_POST['email'] ?? ''));
        $res = Api::post('/auth/resend-verification', ['email' => $email], false);
        flash($res->ok() ? 'success' : 'error', $res->ok() ? 'A new code was sent if the account is awaiting verification.' : $res->describe());
        redirect('/verify-email?email=' . urlencode($email));
    }

    public static function forgotForm(): never
    {
        render('auth/forgot', ['title' => 'Forgot password'], 'guest');
    }

    public static function forgot(): never
    {
        $email = trim((string) ($_POST['email'] ?? ''));
        $res = Api::post('/auth/forgot-password', ['email' => $email], false);
        if (!$res->ok()) {
            flash('error', $res->describe());
            redirect('/forgot-password');
        }
        flash('success', 'If that email belongs to an account, a reset code is on its way.');
        redirect('/reset-password?email=' . urlencode($email));
    }

    public static function resetForm(): never
    {
        render('auth/reset', ['title' => 'Reset password', 'email' => $_GET['email'] ?? ''], 'guest');
    }

    public static function reset(): never
    {
        $email = trim((string) ($_POST['email'] ?? ''));
        $pw = (string) ($_POST['newPassword'] ?? '');
        if ($pw !== (string) ($_POST['confirm'] ?? '')) {
            flash('error', 'Passwords do not match.');
            redirect('/reset-password?email=' . urlencode($email));
        }
        $res = Api::post('/auth/reset-password', ['email' => $email, 'code' => trim((string) ($_POST['code'] ?? '')), 'newPassword' => $pw], false);
        if (!$res->ok()) {
            flash('error', $res->describe());
            redirect('/reset-password?email=' . urlencode($email));
        }
        flash('success', 'Password updated. Sign in with your new password.');
        redirect('/login');
    }

    public static function logout(): never
    {
        if (!empty($_SESSION['tokens'])) {
            Api::post('/auth/logout', [], true, false);
        }
        $_SESSION = [];
        session_destroy();
        session_start();
        flash('success', 'You have been signed out.');
        redirect('/login');
    }
}
