<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\Env;
use App\Core\Request;
use App\Core\Validator;
use App\Services\OrderService;
use App\Services\RewardService;

final class OrderController
{
    public function recent(Request $r): array
    {
        return OrderService::recent((int) $r->user['customerID']);
    }

    public function index(Request $r): array
    {
        $q = Validator::check($_GET, [
            'type' => 'in:deposit,withdrawal,reward',
            'status' => 'int|in:1,2,3,4',
            'from' => 'date',
            'to' => 'date',
            'page' => 'int|min:1',
            'pageSize' => 'int|min:1|max:100',
        ]);
        $all = OrderService::list((int) $r->user['customerID'], array_filter([
            'type' => $q['type'],
            'status' => $q['status'],
            'from' => $q['from'],
            'to' => $q['to'],
        ]));
        $page = $q['page'] ?? 1;
        $size = $q['pageSize'] ?? 20;
        return [
            'items' => array_slice($all, ($page - 1) * $size, $size),
            'page' => $page,
            'pageSize' => $size,
            'total' => count($all),
        ];
    }

    public function ongoing(Request $r): array
    {
        return OrderService::list((int) $r->user['customerID'], ['today' => true, 'includeRewards' => true]);
    }

    public function deposit(Request $r): array
    {
        return OrderService::one((int) $r->user['customerID'], 'deposit', (int) $r->params['id']);
    }

    public function withdrawal(Request $r): array
    {
        return OrderService::one((int) $r->user['customerID'], 'withdrawal', (int) $r->params['id']);
    }

    public function dashboard(Request $r): array
    {
        $cid = (int) $r->user['customerID'];
        $base = rtrim(Env::get('NEWS_IMAGE_BASE', 'https://www.bglcapitaltrading.com/Image/'), '/') . '/';
        $v = time();
        return [
            'totalDeposited' => (float) Db::val("SELECT COALESCE(SUM(depositAmountcurrency), 0) FROM depositOrder WHERE customerID = ? AND CurrentStatus = '3'", [$cid]),
            'totalWithdrawn' => (float) Db::val('SELECT COALESCE(SUM(withdrawAmountLKR), 0) FROM withdrawOrder WHERE customerID = ? AND orderStatus = 3', [$cid]),
            'newsImages' => ['xmNews' => "{$base}2.jpg?v=$v", 'update' => "{$base}3.jpg?v=$v"],
        ];
    }

    public function loginBanner(Request $r): array
    {
        $base = rtrim(Env::get('NEWS_IMAGE_BASE', 'https://www.bglcapitaltrading.com/Image/'), '/') . '/';
        return ['imageUrl' => "{$base}1.jpg?v=" . time()];
    }

    // ---- customer star rewards ----------------------------------------

    public function rewardSummary(Request $r): array
    {
        $s = RewardService::customerSummary((int) $r->user['customerID']);
        $bonusStart = Env::get('BONUS_START_DATE');
        $b = $bonusStart ? RewardService::customerSummary((int) $r->user['customerID'], $bonusStart) : null;
        return $s + [
            'bonusBalance' => $b['balance'] ?? 0,
            'bonusRedeemableAmount' => $b['redeemableAmount'] ?? 0,
        ];
    }

    public function rewardWithdrawals(Request $r): array
    {
        $rows = Db::all('SELECT * FROM StarWIthdrawal WHERE customerID = ? ORDER BY startwithid DESC', [$r->user['customerID']]);
        return array_map([RewardService::class, 'format'], $rows);
    }
}
