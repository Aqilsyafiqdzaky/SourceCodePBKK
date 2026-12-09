<?php

namespace App\Controllers\Warehouse;

use App\Controllers\BaseController;

class DashboardController extends BaseController
{
    public function index()
    {
        $db = db_connect();
        return $this->render('warehouse/dashboard', [
            'title' => 'Dashboard Gudang',
            'processingCount' => $db->table('orders')->where('payment_status', 'verified')->where('status', 'processing')->countAllResults(),
            'shippedCount' => $db->table('orders')->where('payment_status', 'verified')->where('status', 'shipped')->countAllResults(),
            'completedCount' => $db->table('orders')->where('payment_status', 'verified')->where('status', 'completed')->countAllResults(),
            'recentOrders' => $db->table('orders o')->select('o.*, u.name AS customer_name')
                ->join('users u', 'u.id = o.user_id')->where('o.payment_status', 'verified')
                ->whereIn('o.status', ['processing', 'shipped', 'completed'])
                ->orderBy('o.created_at', 'DESC')->limit(8)->get()->getResultArray(),
        ]);
    }
}
