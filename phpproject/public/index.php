<?php
/**
 * BGL Capital User Portal - Front Controller
 */

declare(strict_types=1);

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Start Session with secure cookie settings
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 7200,
        'path'     => '/',
        'domain'   => '',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Load Composer Autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Load Config & Timezone
$appConfig = require __DIR__ . '/../config/app.php';
date_default_timezone_set($appConfig['timezone'] ?? 'Asia/Colombo');

use Core\Router;
use Core\Auth;
use Core\CSRF;

$router = new Router();

// ==========================================
// Public & Authentication Routes
// ==========================================
$router->get('/', 'HomeController@landing');

$router->get('/auth/login', 'AuthController@login');
$router->post('/auth/login', 'AuthController@login', [CSRF::class]);

$router->get('/auth/register', 'AuthController@register');
$router->post('/auth/register', 'AuthController@register', [CSRF::class]);

$router->get('/auth/rf', 'AuthController@referralRedirect');

$router->get('/auth/email-confirmation', 'AuthController@emailConfirmation');
$router->post('/auth/email-confirmation', 'AuthController@emailConfirmation', [CSRF::class]);
$router->post('/auth/resend-code', 'AuthController@resendCode', [CSRF::class]);

$router->get('/auth/kyc-process', 'AuthController@kycProcess');
$router->post('/auth/kyc-process', 'AuthController@kycProcess', [CSRF::class]);

$router->get('/auth/upload-documents', 'AuthController@uploadDocuments');
$router->post('/auth/upload-documents', 'AuthController@uploadDocuments', [CSRF::class]);

$router->get('/auth/check-approval', 'AuthController@checkApproval');

$router->get('/auth/forgot-password', 'AuthController@forgotPassword');
$router->post('/auth/forgot-password', 'AuthController@forgotPassword', [CSRF::class]);

$router->get('/auth/new-password', 'AuthController@newPassword');
$router->post('/auth/new-password', 'AuthController@newPassword', [CSRF::class]);

$router->get('/auth/logout', 'AuthController@logout');

// ==========================================
// Authenticated Dashboard & Home Routes
// ==========================================
$router->get('/home/dashboard', 'HomeController@index', [Auth::class]);
$router->get('/home/pending', 'HomeController@pending', [Auth::class]);
$router->get('/home/trading-platforms', 'HomeController@tradingPlatforms', [Auth::class]);
$router->post('/home/update-platform', 'HomeController@updatePlatformData', [Auth::class, CSRF::class]);
$router->get('/home/banks', 'HomeController@banks', [Auth::class]);
$router->post('/home/save-bank', 'HomeController@saveBank', [Auth::class, CSRF::class]);
$router->post('/home/delete-bank', 'HomeController@deleteBank', [Auth::class, CSRF::class]);
$router->get('/home/profile', 'HomeController@profile', [Auth::class]);
$router->post('/home/profile', 'HomeController@profile', [Auth::class, CSRF::class]);
$router->get('/home/help', 'HomeController@help', [Auth::class]);

// ==========================================
// Deposit Workflow Routes
// ==========================================
$router->get('/deposit', 'DepositController@index', [Auth::class]);
$router->get('/deposit/create', 'DepositController@create', [Auth::class]);
$router->post('/deposit/step2', 'DepositController@step2', [Auth::class, CSRF::class]);
$router->get('/deposit/bank', 'DepositController@bank', [Auth::class]);
$router->post('/deposit/step3', 'DepositController@step3', [Auth::class, CSRF::class]);
$router->get('/deposit/review', 'DepositController@review', [Auth::class]);
$router->post('/deposit/submit', 'DepositController@submit', [Auth::class, CSRF::class]);
$router->get('/deposit/success/{id}', 'DepositController@success', [Auth::class]);
$router->get('/deposit/get-limits', 'DepositController@getLimits');
$router->get('/deposit/get-rates', 'DepositController@getExchangeRates');

// ==========================================
// Withdrawal Workflow Routes
// ==========================================
$router->get('/withdrawal', 'WithdrawalController@index', [Auth::class]);
$router->post('/withdrawal/create', 'WithdrawalController@create', [Auth::class, CSRF::class]);
$router->get('/withdrawal/success/{id}', 'WithdrawalController@success', [Auth::class]);
$router->get('/withdrawal/get-banks', 'WithdrawalController@getCustomerBanks', [Auth::class]);
$router->get('/withdrawal/get-rate', 'WithdrawalController@getRate');

// ==========================================
// Order Tracking Routes
// ==========================================
$router->get('/track-order', 'TrackOrderController@index', [Auth::class]);
$router->get('/track-order/history', 'TrackOrderController@history', [Auth::class]);
$router->get('/track-order/ongoing', 'TrackOrderController@getOngoingOrders', [Auth::class]);

// ==========================================
// Star Rewards Loyalty Routes
// ==========================================
$router->get('/star', 'StarController@index', [Auth::class]);
$router->post('/star/redeem', 'StarController@redeem', [Auth::class, CSRF::class]);

// ==========================================
// Affiliate Program Routes
// ==========================================
$router->get('/affiliate', 'AffiliateController@index', [Auth::class]);
$router->post('/affiliate/join', 'AffiliateController@join', [Auth::class, CSRF::class]);

// ==========================================
// Mobile RESTful API Endpoints (/api/v1)
// ==========================================
$router->post('/api/v1/auth/login', 'ApiController@login');
$router->get('/api/v1/user/dashboard', 'ApiController@dashboard');
$router->get('/api/v1/user/platforms', 'ApiController@platforms');
$router->get('/api/v1/exchange-rates', 'ApiController@rates');
$router->get('/api/v1/orders/ongoing', 'ApiController@ongoingOrders');
$router->get('/api/v1/orders/history', 'ApiController@orderHistory');
$router->get('/api/v1/star/balance', 'ApiController@starBalance');
$router->get('/api/v1/affiliate/overview', 'ApiController@affiliateOverview');

// Dispatch incoming request
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$router->dispatch($uri, $method);
