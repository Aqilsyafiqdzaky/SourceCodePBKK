<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\OrderItemModel;
use App\Models\OrderModel;

class OrdersController extends BaseController
{
    public function index()
    {
        $orders = db_connect()->table('orders o')
            ->select('o.*, u.name AS customer_name, u.email AS customer_email')
            ->join('users u', 'u.id = o.user_id')
            ->orderBy('o.created_at', 'DESC')->get()->getResultArray();
        return $this->render('admin/orders/index', ['title' => 'Semua Pesanan dan Invoice', 'orders' => $orders]);
    }

    public function show(int $id)
    {
        $order = $this->orderWithCustomer($id);
        if (!$order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }
        return $this->render('admin/orders/show', [
            'title' => 'Invoice ' . $order['order_number'],
            'order' => $order,
            'items' => model(OrderItemModel::class)->where('order_id', $id)->findAll(),
            'history' => db_connect()->table('payment_verifications')->where('order_id', $id)->orderBy('created_at', 'DESC')->get()->getResultArray(),
        ]);
    }

    public function verify(int $id)
    {
        $order = model(OrderModel::class)->find($id);
        if (!$order || $order['status'] !== 'waiting_verification') {
            return redirect()->back()->with('error', 'Pesanan tidak berada pada tahap verifikasi pembayaran.');
        }

        $notes = trim((string) $this->request->getPost('notes'));
        model(OrderModel::class)->update($id, [
            'status' => 'processing',
            'payment_status' => 'verified',
            'payment_note' => $notes ?: null,
            'verified_by' => (int) session()->get('user_id'),
            'verified_at' => date('Y-m-d H:i:s'),
        ]);
        db_connect()->table('payment_verifications')->insert([
            'order_id' => $id, 'admin_id' => (int) session()->get('user_id'),
            'decision' => 'approved', 'notes' => $notes ?: null, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to(site_url('admin/pesanan/' . $id))->with('success', 'Pembayaran disetujui. Pesanan masuk ke antrean gudang.');
    }

    public function reject(int $id)
    {
        $order = model(OrderModel::class)->find($id);
        if (!$order || $order['status'] !== 'waiting_verification') {
            return redirect()->back()->with('error', 'Pesanan tidak berada pada tahap verifikasi pembayaran.');
        }

        $notes = trim((string) $this->request->getPost('notes'));
        if ($notes === '') {
            return redirect()->back()->with('error', 'Alasan penolakan wajib diisi.');
        }
        model(OrderModel::class)->update($id, [
            'status' => 'pending_payment',
            'payment_status' => 'rejected',
            'payment_note' => $notes,
        ]);
        db_connect()->table('payment_verifications')->insert([
            'order_id' => $id, 'admin_id' => (int) session()->get('user_id'),
            'decision' => 'rejected', 'notes' => $notes, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to(site_url('admin/pesanan/' . $id))->with('success', 'Pembayaran ditolak. Customer dapat mengunggah bukti baru.');
    }

    private function orderWithCustomer(int $id): ?array
    {
        return db_connect()->table('orders o')->select('o.*, u.name AS customer_name, u.email AS customer_email')
            ->join('users u', 'u.id = o.user_id')->where('o.id', $id)->get()->getRowArray();
    }
}
