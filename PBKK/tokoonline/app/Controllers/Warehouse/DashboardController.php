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
            'processingCount' => $db->table('orders')->where('status', 'processing')->countAllResults(),
            'shippedCount' => $db->table('orders')->where('status', 'shipped')->countAllResults(),
            'recentOrders' => $db->table('orders o')->select('o.*, u.name AS customer_name')
                ->join('users u', 'u.id = o.user_id')->whereIn('o.status', ['processing', 'shipped'])
                ->orderBy('o.created_at', 'DESC')->limit(6)->get()->getResultArray(),
        ]);
    }
}
