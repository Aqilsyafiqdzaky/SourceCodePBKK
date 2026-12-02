<?php

namespace App\Controllers\Warehouse;

use App\Controllers\BaseController;
use App\Models\OrderItemModel;
use App\Models\OrderModel;

class OrdersController extends BaseController
{
    public function index()
    {
        $orders = db_connect()->table('orders o')
            ->select('o.*, u.name AS customer_name')
            ->join('users u', 'u.id = o.user_id')
            ->whereIn('o.status', ['processing', 'shipped'])
            ->orderBy('o.created_at', 'ASC')->get()->getResultArray();
        return $this->render('warehouse/orders/index', ['title' => 'Daftar Pesanan Gudang', 'orders' => $orders]);
    }

    public function show(int $id)
    {
        $order = $this->orderWithCustomer($id);
        if (!$order || !in_array($order['status'], ['processing', 'shipped'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pesanan tidak tersedia untuk gudang.');
        }
        return $this->render('warehouse/orders/show', [
            'title' => 'Detail Pesanan Gudang',
            'order' => $order,
            'items' => model(OrderItemModel::class)->where('order_id', $id)->findAll(),
        ]);
    }

    public function saveTracking(int $id)
    {
        $order = model(OrderModel::class)->find($id);
        if (!$order || $order['status'] !== 'processing') {
            return redirect()->back()->with('error', 'Nomor resi hanya dapat diinput untuk pesanan yang sedang diproses.');
        }
        $tracking = trim((string) $this->request->getPost('tracking_number'));
        if ($tracking === '' || strlen($tracking) > 100) {
            return redirect()->back()->with('error', 'Nomor resi wajib diisi dan maksimal 100 karakter.');
        }
        model(OrderModel::class)->update($id, [
            'tracking_number' => $tracking,
            'status' => 'shipped',
            'shipped_at' => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to(site_url('gudang/pesanan/' . $id))->with('success', 'Nomor resi disimpan. Pesanan ditandai telah dikirim.');
    }

    public function complete(int $id)
    {
        $order = model(OrderModel::class)->find($id);
        if (!$order || $order['status'] !== 'shipped') {
            return redirect()->back()->with('error', 'Hanya pesanan yang sudah dikirim yang dapat diselesaikan.');
        }
        model(OrderModel::class)->update($id, [
            'status' => 'completed',
            'completed_at' => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to(site_url('gudang/pesanan/' . $id))->with('success', 'Pesanan berhasil ditandai selesai.');
    }

    private function orderWithCustomer(int $id): ?array
    {
        return db_connect()->table('orders o')->select('o.*, u.name AS customer_name, u.email AS customer_email')
            ->join('users u', 'u.id = o.user_id')->where('o.id', $id)->get()->getRowArray();
    }
}
