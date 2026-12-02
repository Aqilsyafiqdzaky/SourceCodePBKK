<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class DashboardController extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $data = [
            'title' => 'Dashboard Admin',
            'productCount' => $db->table('products')->countAllResults(),
            'orderCount' => $db->table('orders')->countAllResults(),
            'waitingCount' => $db->table('orders')->where('status', 'waiting_verification')->countAllResults(),
            'customerCount' => $db->table('users')->where('role', 'customer')->countAllResults(),
            'recentOrders' => $db->table('orders')->select('orders.*, users.name AS customer_name')
                ->join('users', 'users.id = orders.user_id')->orderBy('orders.created_at', 'DESC')->limit(6)->get()->getResultArray(),
        ];
        return $this->render('admin/dashboard', $data);
    }
}
