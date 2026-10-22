<?php
namespace Controllers;

use Core\Controller;
use Core\Database;
use Core\Auth;
use Models\Affiliate;

class AffiliateController extends Controller {

    public function index(): void {
        $customerId = Auth::id();
        $user = Auth::user();

        $affiliate = Affiliate::findByCustomerId($customerId);

        $totalClicks = 0;
        $memberCount = 0;
        $affiliatePoints = 0;
        $members = [];

        if ($affiliate) {
            $refMgtId = (int)$affiliate['refer_mgt_id'];
            $totalClicks = Affiliate::getLinkClickCount($refMgtId);
            $memberCount = Affiliate::getDownlineMemberCount($refMgtId);
            $affiliatePoints = Affiliate::getAffiliateAvailablePoints($refMgtId);
            $members = Affiliate::getDownlineMembers($refMgtId);
        }

        $this->render('affiliate/index', [
            'user'            => $user,
            'affiliate'       => $affiliate,
            'totalClicks'     => $totalClicks,
            'memberCount'     => $memberCount,
            'affiliatePoints' => $affiliatePoints,
            'members'         => $members
        ], 'main');
    }

    public function join(): void {
        $customerId = Auth::id();
        $user = Auth::user();

        $existing = Affiliate::findByCustomerId($customerId);
        if (!$existing) {
            Affiliate::insert([
                'customer_id' => $customerId,
                'name'        => trim($user['fname'] . ' ' . $user['lname']),
                'get_email'   => $user['email'],
                'add_date'    => date('Y-m-d'),
            ]);
            $_SESSION['flash_success'] = 'Congratulations! You are now an official BGL Capital Affiliate Partner.';
        }

        $this->redirect('/affiliate');
    }
}
