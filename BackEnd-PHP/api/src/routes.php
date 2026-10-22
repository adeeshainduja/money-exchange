<?php
declare(strict_types=1);

use App\Controllers\AffiliateController as Aff;
use App\Controllers\AuthController as A;
use App\Controllers\ChatController as Chat;
use App\Controllers\CustomerController as Cu;
use App\Controllers\DepositController as D;
use App\Controllers\ExchangeController as Ex;
use App\Controllers\KycController as K;
use App\Controllers\OrderController as O;
use App\Controllers\RewardController as Rw;
use App\Controllers\WithdrawalController as W;
use App\Core\Router;

/*
 * Gates: auth (token, not blocked) | approved (stage 4 + position 2) | affiliate (approved + referManager row)
 */
return static function (Router $r): void {
    $r->add('GET', '/health', static fn() => ['status' => 'ok', 'time' => date('c')]);

    // Auth (public)
    $r->add('POST', '/auth/register', [A::class, 'register']);
    $r->add('POST', '/auth/verify-email', [A::class, 'verifyEmail']);
    $r->add('POST', '/auth/resend-verification', [A::class, 'resendVerification']);
    $r->add('POST', '/auth/login', [A::class, 'login']);
    $r->add('POST', '/auth/refresh', [A::class, 'refresh']);
    $r->add('POST', '/auth/logout', [A::class, 'logout']);
    $r->add('POST', '/auth/forgot-password', [A::class, 'forgotPassword']);
    $r->add('POST', '/auth/forgot-password/resend', [A::class, 'resendForgotPassword']);
    $r->add('POST', '/auth/reset-password', [A::class, 'resetPassword']);
    $r->add('GET', '/referrals/{referralId}/click', [A::class, 'referralClick']);
    $r->add('GET', '/content/terms', [Cu::class, 'terms']);
    $r->add('GET', '/content/login-banner', [O::class, 'loginBanner']);

    // KYC
    $r->add('GET', '/kyc/details', [K::class, 'details'], ['auth']);
    $r->add('PUT', '/kyc/details', [K::class, 'saveDetails'], ['auth']);
    $r->add('POST', '/kyc/documents', [K::class, 'documents'], ['auth']);
    $r->add('GET', '/kyc/status', [K::class, 'status'], ['auth']);

    // Customer
    $r->add('GET', '/customers/me', [Cu::class, 'me'], ['auth']);
    $r->add('GET', '/customers/me/bank-accounts', [Cu::class, 'banks'], ['auth']);
    $r->add('POST', '/customers/me/bank-accounts', [Cu::class, 'addBank'], ['auth']);
    $r->add('DELETE', '/customers/me/bank-accounts/{bankAccountId}', [Cu::class, 'deleteBank'], ['auth']);

    // Trading platforms
    $r->add('GET', '/trading-platforms', [Cu::class, 'platforms'], ['auth']);
    $r->add('PUT', '/trading-platforms/{platformId}/my-account', [Cu::class, 'saveMyAccount'], ['auth']);
    $r->add('GET', '/trading-platforms/{platformId}/limits', [Cu::class, 'limits'], ['auth']);

    // Exchange / reference data
    $r->add('GET', '/exchange/payment-methods', [Ex::class, 'paymentMethods'], ['auth']);
    $r->add('GET', '/exchange/currencies', [Ex::class, 'currencies'], ['auth']);
    $r->add('GET', '/exchange/rates/latest', [Ex::class, 'latest'], ['auth']);
    $r->add('GET', '/exchange/rates', [Ex::class, 'rates'], ['auth']);
    $r->add('GET', '/company-bank-accounts', [Ex::class, 'companyBanks'], ['auth']);

    // Deposits / withdrawals
    $r->add('GET', '/deposits/form-options', [D::class, 'formOptions'], ['approved']);
    $r->add('POST', '/deposits', [D::class, 'create'], ['approved']);
    $r->add('GET', '/withdrawals/form-options', [W::class, 'formOptions'], ['approved']);
    $r->add('POST', '/withdrawals', [W::class, 'create'], ['approved']);

    // Orders + dashboard
    $r->add('GET', '/orders/recent', [O::class, 'recent'], ['auth']);
    $r->add('GET', '/orders/ongoing', [O::class, 'ongoing'], ['auth']);
    $r->add('GET', '/orders/deposits/{id}', [O::class, 'deposit'], ['auth']);
    $r->add('GET', '/orders/withdrawals/{id}', [O::class, 'withdrawal'], ['auth']);
    $r->add('GET', '/orders', [O::class, 'index'], ['auth']);
    $r->add('GET', '/dashboard', [O::class, 'dashboard'], ['approved']);

    // Customer star rewards
    $r->add('GET', '/rewards/summary', [O::class, 'rewardSummary'], ['approved']);
    $r->add('GET', '/rewards/withdrawals', [O::class, 'rewardWithdrawals'], ['approved']);
    $r->add('POST', '/rewards/withdrawals/xm', [Rw::class, 'customerXm'], ['approved']);
    $r->add('POST', '/rewards/withdrawals/bonus-xm', [Rw::class, 'customerBonusXm'], ['approved']);
    $r->add('POST', '/rewards/withdrawals/bank', [Rw::class, 'customerBank'], ['approved']);

    // Affiliate
    $r->add('GET', '/affiliate', [Aff::class, 'show'], ['approved']);
    $r->add('POST', '/affiliate', [Aff::class, 'join'], ['approved']);
    $r->add('GET', '/affiliate/dashboard', [Aff::class, 'dashboard'], ['affiliate']);
    $r->add('GET', '/affiliate/members', [Aff::class, 'members'], ['affiliate']);
    $r->add('GET', '/affiliate/rewards', [Aff::class, 'rewards'], ['affiliate']);
    $r->add('POST', '/affiliate/rewards/withdrawals/xm', [Rw::class, 'affiliateXm'], ['affiliate']);
    $r->add('POST', '/affiliate/rewards/withdrawals/bank', [Rw::class, 'affiliateBank'], ['affiliate']);

    // Chat
    $r->add('GET', '/chat/messages', [Chat::class, 'messages'], ['auth']);
    $r->add('POST', '/chat/messages', [Chat::class, 'send'], ['auth']);
};
