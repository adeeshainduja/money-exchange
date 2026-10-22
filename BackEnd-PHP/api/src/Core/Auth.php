<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Token issuing and access gates.
 *
 *  auth      valid token, customer exists and is not blocked
 *  approved  auth + RegistrationStage 4 + customerPosition 2
 *  affiliate approved + has a referManager row
 */
final class Auth
{
    public static function issueTokens(int $customerId): array
    {
        $access = Env::int('JWT_ACCESS_TTL', 3600);
        $refresh = Env::int('JWT_REFRESH_TTL', 2592000);
        return [
            'accessToken' => Jwt::encode(['sub' => $customerId, 'typ' => 'access'], $access),
            'refreshToken' => Jwt::encode(['sub' => $customerId, 'typ' => 'refresh'], $refresh),
            'expiresIn' => $access,
        ];
    }

    public static function gate(string $gate, Request $req): void
    {
        $token = $req->bearer();
        $claims = $token ? Jwt::decode($token) : null;
        if (!$claims || ($claims['typ'] ?? '') !== 'access') {
            throw ApiException::unauthorized('Missing or expired token');
        }

        $user = Db::row(
            'SELECT customerID, FName, LName, email, RegistrationStage, customerPosition, isBlock, RefeManagerID
             FROM regCustomers WHERE customerID = ?',
            [(int) $claims['sub']]
        );
        if (!$user) {
            throw ApiException::unauthorized('Account not found');
        }
        if (!empty($user['isBlock'])) {
            throw ApiException::forbidden('ACCOUNT_BLOCKED', 'Account blocked, contact the BGL team');
        }
        $req->user = $user;

        if ($gate === 'auth') {
            return;
        }

        $step = self::nextStep($user);
        if ((int) $user['RegistrationStage'] !== 4) {
            throw ApiException::forbidden('REGISTRATION_INCOMPLETE', 'Complete your registration first', ['nextStep' => $step]);
        }
        if ((int) $user['customerPosition'] !== 2) {
            throw ApiException::forbidden('NOT_APPROVED', 'Your account is awaiting approval', ['nextStep' => $step]);
        }
        if ($gate === 'approved') {
            return;
        }

        if ($gate === 'affiliate') {
            $id = Db::val('SELECT TOP 1 refermgtID FROM referManager WHERE customerID = ?', [$user['customerID']]);
            if (!$id) {
                throw ApiException::forbidden('NOT_AFFILIATE', 'You are not an affiliate');
            }
            $req->affiliateId = (int) $id;
            return;
        }
        throw new \LogicException("Unknown gate $gate");
    }

    public static function nextStep(array $user): string
    {
        return match ((int) $user['RegistrationStage']) {
            1 => 'VERIFY_EMAIL',
            2 => 'KYC_DETAILS',
            3 => 'KYC_DOCUMENTS',
            default => ((int) $user['customerPosition'] === 2) ? 'DASHBOARD' : 'AWAIT_APPROVAL',
        };
    }

    public static function isAffiliate(int $customerId): bool
    {
        return (int) Db::val('SELECT COUNT(*) FROM referManager WHERE customerID = ?', [$customerId]) > 0;
    }
}
