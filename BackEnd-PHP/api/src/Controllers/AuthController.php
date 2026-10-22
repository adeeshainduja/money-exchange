<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Auth;
use App\Core\Clock;
use App\Core\Db;
use App\Core\Env;
use App\Core\Jwt;
use App\Core\Mailer;
use App\Core\Password;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;

final class AuthController
{
    public function register(Request $r): array
    {
        RateLimiter::hit('register:' . $r->ip(), 10, 3600);
        $in = Validator::check($r->body(), [
            'firstName' => 'required|min:1|max:100',
            'email' => 'required|email|max:150',
            'password' => 'required|min:6|max:100',
            'agreeToTerms' => 'required|bool',
            'referralId' => 'int',
            'captchaToken' => '',
        ]);
        if (!$in['agreeToTerms']) {
            throw ApiException::validation(['agreeToTerms' => 'You must accept the terms']);
        }
        $this->checkCaptcha($in['captchaToken'], $r->ip());

        $email = strtolower($in['email']);
        if (Db::val('SELECT COUNT(*) FROM regCustomers WHERE email = ?', [$email]) > 0) {
            throw new ApiException('EMAIL_EXISTS', 'An account with this email already exists', 409);
        }

        $ref = null;
        if ($in['referralId']) {
            $exists = Db::val('SELECT COUNT(*) FROM referManager WHERE refermgtID = ?', [$in['referralId']]);
            $ref = $exists ? $in['referralId'] : null;
        }

        $code = random_int(100000, 999999);
        $id = Db::insert('regCustomers', [
            'FName' => $in['firstName'],
            'email' => $email,
            'Password' => Password::store($in['password']),
            'AgreeToTerms' => 1,
            'customerPosition' => 1,
            'dateofJoin' => Clock::dateTime(),
            'RegistrationStage' => 1,
            'emailverificationcode' => $code,
            'emailVerificationstatus' => 0,
            'RefeManagerID' => $ref,
        ]);
        Mailer::sendTemplate($email, 'Email Verification - BGL CAPITAL', 'emailVerification.html', ['verificationcode' => $code]);

        Response::ok([
            'customerId' => $id,
            'registrationStage' => 1,
            'nextStep' => 'VERIFY_EMAIL',
        ] + Auth::issueTokens($id), 201);
    }

    public function verifyEmail(Request $r): array
    {
        $in = Validator::check($r->body(), ['email' => 'required|email', 'code' => 'required']);
        RateLimiter::hit('verify:' . strtolower($in['email']), 8, 900);

        $u = Db::row('SELECT customerID, emailverificationcode, RegistrationStage, customerPosition, isBlock FROM regCustomers WHERE email = ?', [strtolower($in['email'])]);
        if (!$u || (string) $u['emailverificationcode'] !== (string) $in['code']) {
            throw new ApiException('INVALID_OTP', 'Invalid verification code. Please try again.', 400);
        }
        if ((int) $u['RegistrationStage'] < 2) {
            Db::update('regCustomers', [
                'emailVerificationstatus' => 1,
                'emailverifiyDate' => Clock::date(),
                'emailVerifyDate' => Clock::date(),
                'RegistrationStage' => 2,
            ], 'customerID', $u['customerID']);
            $u['RegistrationStage'] = 2;
        }
        RateLimiter::clear('verify:' . strtolower($in['email']));
        return [
            'registrationStage' => (int) $u['RegistrationStage'],
            'nextStep' => Auth::nextStep($u),
        ] + Auth::issueTokens((int) $u['customerID']);
    }

    public function resendVerification(Request $r): array
    {
        $in = Validator::check($r->body(), ['email' => 'required|email']);
        RateLimiter::hit('resendv:' . strtolower($in['email']), 5, 900);
        $u = Db::row('SELECT customerID, email, emailverificationcode, RegistrationStage FROM regCustomers WHERE email = ?', [strtolower($in['email'])]);
        if ($u && (int) $u['RegistrationStage'] === 1) {
            Mailer::sendTemplate($u['email'], 'Email Verification - BGL CAPITAL', 'emailVerification.html', ['verificationcode' => $u['emailverificationcode']]);
        }
        return ['sent' => true];
    }

    public function login(Request $r): array
    {
        $in = Validator::check($r->body(), ['email' => 'required|email', 'password' => 'required']);
        $email = strtolower($in['email']);
        $key = 'login:' . $r->ip() . ':' . $email;
        RateLimiter::hit($key, 10, 900);

        $rows = Db::all(
            'SELECT customerID, Password, RegistrationStage, customerPosition, isBlock FROM regCustomers WHERE email = ?',
            [$email]
        );
        // Duplicate emails exist in the legacy data ("Too Many Account"), refuse to guess which one is meant.
        if (count($rows) > 1) {
            throw ApiException::forbidden('ACCOUNT_BLOCKED', 'Too many accounts for this email, contact the BGL team');
        }
        $u = $rows[0] ?? null;
        if (!$u || !Password::verify($in['password'], $u['Password'])) {
            throw ApiException::unauthorized('Username or password incorrect', 'INVALID_CREDENTIALS');
        }
        if (!empty($u['isBlock'])) {
            throw ApiException::forbidden('ACCOUNT_BLOCKED', 'Account blocked, contact the BGL team');
        }
        RateLimiter::clear($key);

        $id = (int) $u['customerID'];
        return [
            'nextStep' => Auth::nextStep($u),
            'customer' => [
                'customerId' => $id,
                'registrationStage' => (int) $u['RegistrationStage'],
                'customerPosition' => (int) $u['customerPosition'],
                'isAffiliate' => Auth::isAffiliate($id),
                'isApproved' => (int) $u['RegistrationStage'] === 4 && (int) $u['customerPosition'] === 2,
            ],
        ] + Auth::issueTokens($id);
    }

    public function refresh(Request $r): array
    {
        $in = Validator::check($r->body(), ['refreshToken' => 'required']);
        $claims = Jwt::decode($in['refreshToken']);
        if (!$claims || ($claims['typ'] ?? '') !== 'refresh') {
            throw ApiException::unauthorized('Invalid refresh token');
        }
        $u = Db::row('SELECT customerID, isBlock FROM regCustomers WHERE customerID = ?', [(int) $claims['sub']]);
        if (!$u || !empty($u['isBlock'])) {
            throw ApiException::unauthorized('Account unavailable');
        }
        return Auth::issueTokens((int) $u['customerID']);
    }

    /** Tokens are stateless; the client discards them. Kept for API symmetry. */
    public function logout(Request $r): array
    {
        return [];
    }

    public function forgotPassword(Request $r): array
    {
        $in = Validator::check($r->body(), ['email' => 'required|email']);
        $email = strtolower($in['email']);
        RateLimiter::hit('forgot:' . $email, 5, 900);

        $rows = Db::all('SELECT customerID, email FROM regCustomers WHERE email = ?', [$email]);
        if (count($rows) === 1) {
            $cid = (int) $rows[0]['customerID'];
            $code = (string) random_int(100000, 999999);
            $existing = Db::val('SELECT TOP 1 psID FROM forgetPassword WHERE customerID = ? AND email = ?', [$cid, $rows[0]['email']]);
            if ($existing) {
                Db::update('forgetPassword', ['newEmailcode' => $code], 'psID', $existing);
            } else {
                Db::insert('forgetPassword', ['customerID' => $cid, 'email' => $rows[0]['email'], 'newEmailcode' => $code]);
            }
            Mailer::sendTemplate($rows[0]['email'], 'Reset Password Verification - BGL CAPITAL', 'EmailResetcode.html', ['verificationcode' => $code]);
        }
        // Same answer whether or not the email exists, so accounts cannot be enumerated.
        return ['sent' => true];
    }

    public function resendForgotPassword(Request $r): array
    {
        $in = Validator::check($r->body(), ['email' => 'required|email']);
        $email = strtolower($in['email']);
        RateLimiter::hit('forgot:' . $email, 5, 900);
        $code = Db::val('SELECT TOP 1 newEmailcode FROM forgetPassword WHERE email = ? AND newEmailcode IS NOT NULL ORDER BY psID DESC', [$email]);
        if ($code) {
            Mailer::sendTemplate($email, 'Reset Password Verification - BGL CAPITAL', 'EmailResetcode.html', ['verificationcode' => $code]);
        }
        return ['sent' => true];
    }

    public function resetPassword(Request $r): array
    {
        $in = Validator::check($r->body(), ['email' => 'required|email', 'code' => 'required', 'newPassword' => 'required|min:6|max:100']);
        $email = strtolower($in['email']);
        RateLimiter::hit('reset:' . $email, 8, 900);

        $row = Db::row('SELECT TOP 1 psID, customerID FROM forgetPassword WHERE email = ? AND newEmailcode = ?', [$email, (string) $in['code']]);
        if (!$row) {
            throw new ApiException('INVALID_OTP', 'Check your verification code and email', 400);
        }
        Db::update('regCustomers', ['Password' => Password::store($in['newPassword'])], 'customerID', $row['customerID']);
        Db::update('forgetPassword', ['newEmailcode' => null], 'psID', $row['psID']); // single use
        RateLimiter::clear('reset:' . $email);
        Mailer::sendTemplate($email, 'Password has been reset - BGL CAPITAL', 'afterPasswordreset.html');
        return [];
    }

    /** Public affiliate link landing: counts the click. */
    public function referralClick(Request $r): array
    {
        $id = (int) $r->params['referralId'];
        if (!Db::val('SELECT COUNT(*) FROM referManager WHERE refermgtID = ?', [$id])) {
            throw ApiException::notFound('Referral not found');
        }
        $now = Clock::now();
        Db::insert('linkClick', [
            'LinkUrl' => rtrim(Env::get('PORTAL_URL', ''), '/') . '/register?r=' . $id,
            'clickCount' => 0,
            'referMgtID' => $id,
            'clickDate' => $now->format('Y-m-d'),
            'clickMonth' => (int) $now->format('n'),
            'clickYear' => (int) $now->format('Y'),
        ]);
        return ['referralId' => $id];
    }

    private function checkCaptcha(?string $token, string $ip): void
    {
        $secret = Env::get('RECAPTCHA_SECRET', '');
        if ($secret === '') {
            return; // disabled (development)
        }
        $fail = new ApiException('CAPTCHA_FAILED', 'reCAPTCHA verification failed. Please try again.', 400);
        if (!$token) {
            throw $fail;
        }
        $ctx = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query(['secret' => $secret, 'response' => $token, 'remoteip' => $ip]),
            'timeout' => 10,
        ]]);
        $res = @file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $ctx);
        $json = $res ? json_decode($res, true) : null;
        if (!is_array($json) || empty($json['success'])) {
            throw $fail;
        }
    }
}
