<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\RewardService;

/** Redemption endpoints for both customers (/rewards/...) and affiliates (/affiliate/rewards/...). */
final class RewardController
{
    private function xm(Request $r, array $owner, bool $bonus = false): never
    {
        $in = Validator::check($r->body(), ['xmAccount' => 'required|max:50', 'amount' => 'required|int']);
        Response::ok(RewardService::redeem($owner, $in['amount'], ['xmAccount' => $in['xmAccount']], $bonus), 201);
    }

    private function bank(Request $r, array $owner): never
    {
        $in = Validator::check($r->body(), ['bankAccountId' => 'required|int', 'amount' => 'required|int']);
        Response::ok(RewardService::redeem($owner, $in['amount'], ['bankAccountId' => $in['bankAccountId']]), 201);
    }

    private function customer(Request $r): array
    {
        $id = (int) $r->user['customerID'];
        return ['type' => 'customer', 'id' => $id, 'customerId' => $id];
    }

    private function affiliate(Request $r): array
    {
        return ['type' => 'affiliate', 'id' => (int) $r->affiliateId, 'customerId' => (int) $r->user['customerID']];
    }

    public function customerXm(Request $r): never
    {
        $this->xm($r, $this->customer($r));
    }

    public function customerBonusXm(Request $r): never
    {
        $this->xm($r, $this->customer($r), true);
    }

    public function customerBank(Request $r): never
    {
        $this->bank($r, $this->customer($r));
    }

    public function affiliateXm(Request $r): never
    {
        $this->xm($r, $this->affiliate($r));
    }

    public function affiliateBank(Request $r): never
    {
        $this->bank($r, $this->affiliate($r));
    }
}
