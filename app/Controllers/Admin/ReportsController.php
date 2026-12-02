<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class ReportsController extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $completed = $db->table('orders')->where('status', 'completed')->selectSum('grand_total')->get()->getRowArray();
        $paid = $db->table('orders')->whereIn('status', ['processing', 'shipped', 'completed'])->selectSum('grand_total')->get()->getRowArray();
        $summary = [
            'completedRevenue' => (float) ($completed['grand_total'] ?? 0),
            'paidRevenue' => (float) ($paid['grand_total'] ?? 0),
            'completedOrders' => $db->table('orders')->where('status', 'completed')->countAllResults(),
            'totalOrders' => $db->table('orders')->countAllResults(),
        ];
        $monthly = $db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, COUNT(*) AS order_count, SUM(grand_total) AS revenue FROM orders WHERE status IN ('processing','shipped','completed') GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY month_key DESC LIMIT 12")->getResultArray();
        return $this->render('admin/reports/index', ['title' => 'Laporan Penjualan', 'summary' => $summary, 'monthly' => $monthly]);
    }
}
