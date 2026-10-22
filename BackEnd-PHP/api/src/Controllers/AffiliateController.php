<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Clock;
use App\Core\Db;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\RewardService;

final class AffiliateController
{
    private const STAGES = [1 => 'Basic Stage', 2 => 'Email Verified', 3 => 'KYP Process', 4 => 'Complete'];

    public function show(Request $r): array
    {
        $row = Db::row('SELECT TOP 1 refermgtID FROM referManager WHERE customerID = ?', [$r->user['customerID']]);
        $id = $row ? (int) $row['refermgtID'] : null;
        return [
            'isAffiliate' => $id !== null,
            'email' => $r->user['email'],
            'referralId' => $id,
            'referralLink' => $id ? rtrim(Env::get('PORTAL_URL', ''), '/') . '/register?r=' . $id : null,
        ];
    }

    public function join(Request $r): array
    {
        $in = Validator::check($r->body(), ['name' => 'required|max:150', 'email' => 'required|email|max:150']);
        if (!Db::val('SELECT COUNT(*) FROM referManager WHERE customerID = ?', [$r->user['customerID']])) {
            Db::insert('referManager', [
                'customerID' => $r->user['customerID'],
                'Name' => $in['name'],
                'getEmail' => $in['email'],
                'AddDate' => Clock::dateTime(),
            ]);
        }
        Response::ok($this->show($r), 201);
    }

    public function dashboard(Request $r): array
    {
        $aff = (int) $r->affiliateId;
        $s = RewardService::affiliateSummary($aff);
        $rows = Db::all(
            'SELECT * FROM StarWIthdrawal WHERE affiliateID = ? AND isApproved IN (0, 1) AND (data IS NULL OR data <> 1) ORDER BY startwithid DESC',
            [$aff]
        );
        return [
            'linkClicks' => (int) Db::val('SELECT COUNT(*) FROM linkClick WHERE referMgtID = ?', [$aff]),
            'totalReferred' => (int) Db::val('SELECT COUNT(*) FROM regCustomers WHERE RefeManagerID = ?', [$aff]),
            'rewardBalance' => $s['balance'],
            'redeemableAmount' => $s['redeemableAmount'],
            'bonusBalance' => 0,
            'rewardWithdrawals' => array_map([RewardService::class, 'format'], $rows),
        ];
    }

    public function members(Request $r): array
    {
        $rows = Db::all(
            'SELECT c.customerID, c.RegistrationStage,
                    COALESCE((SELECT SUM(m.bonus) FROM depositMonitor m JOIN depositOrder o ON o.customdepositID = m.depositOrderID WHERE o.customerID = c.customerID), 0)
                  + COALESCE((SELECT SUM(m.vbonus) FROM withdrawMonitor m JOIN withdrawOrder o ON o.withdrawalID = m.withdrawOrderID WHERE o.customerID = c.customerID), 0) AS stars
             FROM regCustomers c WHERE c.RefeManagerID = ? ORDER BY stars DESC, c.customerID',
            [(int) $r->affiliateId]
        );
        $salt = (string) Env::get('JWT_SECRET');
        // Identity is deliberately masked; the pseudonym is stable per member.
        return array_map(static fn($m) => [
            'customerId' => (int) $m['customerID'],
            'displayName' => 'Member-' . sprintf('%06d', hexdec(substr(hash('sha256', $salt . $m['customerID']), 0, 7)) % 1000000),
            'email' => '****@****.com',
            'phone' => '********',
            'registrationStage' => self::STAGES[(int) $m['RegistrationStage']] ?? '-',
            'starRewards' => (float) $m['stars'],
        ], $rows);
    }

    public function rewards(Request $r): array
    {
        $s = RewardService::affiliateSummary((int) $r->affiliateId);
        return ['affiliateId' => (int) $r->affiliateId, 'balance' => $s['balance'], 'redeemableAmount' => $s['redeemableAmount']];
    }
}
