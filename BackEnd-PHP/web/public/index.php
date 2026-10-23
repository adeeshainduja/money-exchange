<?php
declare(strict_types=1);

// When using the PHP built-in web server, let it serve existing static files directly
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $file = __DIR__ . $path;
    if ($path !== '/' && is_file($file)) {
        return false;
    }
}

require __DIR__ . '/../src/bootstrap.php';

use Web\Pages\Account;
use Web\Pages\Ajax;
use Web\Pages\Auth;
use Web\Pages\Chat;
use Web\Pages\Money;
use Web\Pages\Onboarding;
use Web\Pages\Rewards;

$routes = [
    // guest
    'GET /' => [Auth::class, 'home'],
    'GET /login' => [Auth::class, 'loginForm'],
    'POST /login' => [Auth::class, 'login'],
    'GET /register' => [Auth::class, 'registerForm'],
    'POST /register' => [Auth::class, 'register'],
    'GET /verify-email' => [Auth::class, 'verifyForm'],
    'POST /verify-email' => [Auth::class, 'verify'],
    'POST /verify-email/resend' => [Auth::class, 'resendVerification'],
    'GET /forgot-password' => [Auth::class, 'forgotForm'],
    'POST /forgot-password' => [Auth::class, 'forgot'],
    'GET /reset-password' => [Auth::class, 'resetForm'],
    'POST /reset-password' => [Auth::class, 'reset'],
    'POST /logout' => [Auth::class, 'logout'],

    // onboarding
    'GET /kyc' => [Onboarding::class, 'detailsForm'],
    'POST /kyc' => [Onboarding::class, 'saveDetails'],
    'GET /kyc/documents' => [Onboarding::class, 'documentsForm'],
    'POST /kyc/documents' => [Onboarding::class, 'uploadDocuments'],
    'GET /pending' => [Onboarding::class, 'pending'],

    // account
    'GET /dashboard' => [Account::class, 'dashboard'],
    'GET /orders' => [Account::class, 'orders'],
    'GET /banks' => [Account::class, 'banks'],
    'POST /banks' => [Account::class, 'addBank'],
    'POST /banks/delete' => [Account::class, 'deleteBank'],
    'GET /platforms' => [Account::class, 'platforms'],
    'POST /platforms' => [Account::class, 'savePlatform'],
    'GET /profile' => [Account::class, 'profile'],
    'GET /terms' => [Account::class, 'terms'],

    // money
    'GET /deposit' => [Money::class, 'depositForm'],
    'POST /deposit' => [Money::class, 'deposit'],
    'GET /withdraw' => [Money::class, 'withdrawForm'],
    'POST /withdraw' => [Money::class, 'withdraw'],

    // rewards + affiliate
    'GET /rewards' => [Rewards::class, 'rewards'],
    'POST /rewards/redeem' => [Rewards::class, 'redeem'],
    'GET /affiliate' => [Rewards::class, 'affiliate'],
    'POST /affiliate/join' => [Rewards::class, 'join'],
    'GET /affiliate/dashboard' => [Rewards::class, 'affiliateDashboard'],
    'GET /affiliate/members' => [Rewards::class, 'affiliateMembers'],
    'POST /affiliate/redeem' => [Rewards::class, 'affiliateRedeem'],

    // chat
    'GET /chat' => [Chat::class, 'page'],

    // ajax (session-authenticated proxies to the API)
    'GET /ajax/payment-methods' => [Ajax::class, 'paymentMethods'],
    'GET /ajax/rates' => [Ajax::class, 'rates'],
    'GET /ajax/limits' => [Ajax::class, 'limits'],
    'GET /ajax/kyc-status' => [Ajax::class, 'kycStatus'],
    'GET /ajax/ongoing' => [Ajax::class, 'ongoing'],
    'GET /ajax/chat' => [Ajax::class, 'chatMessages'],
    'POST /ajax/chat' => [Ajax::class, 'chatSend'],
];

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = base_path();
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base)) ?: '/';
}
$path = '/' . trim($path, '/');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'HEAD') {
    $method = 'GET';
}
$key = $method . ' ' . $path;

if (!isset($routes[$key])) {
    http_response_code(404);
    render('pages/error', ['title' => 'Not found', 'code' => 404, 'message' => 'The page you are looking for does not exist.'], user() ? 'app' : 'guest');
}

if (is_post()) {
    csrf_check();
}
[$class, $method] = $routes[$key];
$class::$method();
