<?php
namespace Controllers;

use Core\Controller;
use Core\Auth;
use Models\DepositOrder;
use Models\WithdrawOrder;

class TrackOrderController extends Controller {

    public function index(): void {
        $customerId = Auth::id();

        $deposits = DepositOrder::getCustomerRecent($customerId, 10);
        $withdrawals = WithdrawOrder::getCustomerRecent($customerId, 10);

        $this->render('track/index', [
            'deposits'    => $deposits,
            'withdrawals' => $withdrawals
        ], 'main');
    }

    public function history(): void {
        $customerId = Auth::id();

        $deposits = DepositOrder::getCustomerHistory($customerId, 100);
        $withdrawals = WithdrawOrder::getCustomerHistory($customerId, 100);

        $this->render('track/index', [
            'deposits'    => $deposits,
            'withdrawals' => $withdrawals
        ], 'main');
    }

    public function getOngoingOrders(): void {
        $customerId = Auth::id();

        $deposits = DepositOrder::getCustomerOngoing($customerId);
        $withdrawals = WithdrawOrder::getCustomerOngoing($customerId);

        if ($this->isAjax()) {
            $this->render('track/_ongoing_partial', [
                'deposits'    => $deposits,
                'withdrawals' => $withdrawals
            ], 'none');
            return;
        }

        $this->json([
            'deposits'    => $deposits,
            'withdrawals' => $withdrawals
        ]);
    }
}
