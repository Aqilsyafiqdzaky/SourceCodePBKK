<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\OrderStatusHistoryModel;

class OrdersController extends BaseController
{
    public function index()
    {
        $orders = db_connect()->table('orders o')
            ->select('o.*, u.name AS customer_name, u.email AS customer_email')
            ->join('users u', 'u.id = o.user_id')
            ->orderBy('o.created_at', 'DESC')->get()->getResultArray();

        return $this->render('admin/orders/index', [
            'title'  => 'Semua Pesanan dan Invoice',
            'orders' => $orders,
        ]);
    }

    public function show(int $id)
    {
        $order = $this->orderWithCustomer($id);
        if (! $order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        return $this->render('admin/orders/show', [
            'title'               => 'Invoice ' . $order['order_number'],
            'order'               => $order,
            'items'               => model(OrderItemModel::class)->where('order_id', $id)->findAll(),
            'verificationHistory' => db_connect()->table('payment_verifications')->where('order_id', $id)->orderBy('created_at', 'DESC')->get()->getResultArray(),
            'statusHistory'       => model(OrderStatusHistoryModel::class)->forOrder($id),
        ]);
    }

    public function verify(int $id)
    {
        $actorId = (int) session()->get('user_id');
        $notes = trim((string) $this->request->getPost('notes'));
        $db = db_connect();
        $db->transBegin();

        $order = $db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id])->getRowArray();
        if (! $order || $order['status'] !== 'waiting_verification' || $order['payment_status'] !== 'submitted') {
            $db->transRollback();
            return redirect()->back()->with('error', 'Pesanan tidak berada pada tahap verifikasi pembayaran.');
        }

        $updated = model(OrderModel::class)->update($id, [
            'status'         => 'processing',
            'payment_status' => 'verified',
            'payment_note'   => $notes ?: null,
            'verified_by'    => $actorId,
            'verified_at'    => date('Y-m-d H:i:s'),
        ]);
        $verificationInserted = $db->table('payment_verifications')->insert([
            'order_id'   => $id,
            'admin_id'   => $actorId,
            'decision'   => 'approved',
            'notes'      => $notes ?: null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $historyRecorded = model(OrderStatusHistoryModel::class)->record(
            $id,
            'waiting_verification',
            'processing',
            $actorId,
            $notes ?: 'Pembayaran diterima.'
        );

        if (! $updated || ! $verificationInserted || ! $historyRecorded || $db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Verifikasi gagal disimpan. Tidak ada perubahan yang diterapkan.');
        }

        $db->transCommit();
        return redirect()->to(site_url('admin/pesanan/' . $id))->with('success', 'Pembayaran disetujui. Pesanan masuk ke antrean gudang.');
    }

    public function reject(int $id)
    {
        $notes = trim((string) $this->request->getPost('notes'));
        if ($notes === '') {
            return redirect()->back()->with('error', 'Alasan penolakan wajib diisi.');
        }

        $actorId = (int) session()->get('user_id');
        $db = db_connect();
        $db->transBegin();

        $order = $db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id])->getRowArray();
        if (! $order || $order['status'] !== 'waiting_verification' || $order['payment_status'] !== 'submitted') {
            $db->transRollback();
            return redirect()->back()->with('error', 'Pesanan tidak berada pada tahap verifikasi pembayaran.');
        }

        $updated = model(OrderModel::class)->update($id, [
            'status'         => 'pending_payment',
            'payment_status' => 'rejected',
            'payment_note'   => $notes,
        ]);
        $verificationInserted = $db->table('payment_verifications')->insert([
            'order_id'   => $id,
            'admin_id'   => $actorId,
            'decision'   => 'rejected',
            'notes'      => $notes,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $historyRecorded = model(OrderStatusHistoryModel::class)->record(
            $id,
            'waiting_verification',
            'pending_payment',
            $actorId,
            'Bukti ditolak: ' . $notes
        );

        if (! $updated || ! $verificationInserted || ! $historyRecorded || $db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Penolakan pembayaran gagal disimpan. Tidak ada perubahan yang diterapkan.');
        }

        $db->transCommit();
        return redirect()->to(site_url('admin/pesanan/' . $id))->with('success', 'Pembayaran ditolak. Customer dapat mengunggah bukti baru.');
    }

    private function orderWithCustomer(int $id): ?array
    {
        return db_connect()->table('orders o')->select('o.*, u.name AS customer_name, u.email AS customer_email')
            ->join('users u', 'u.id = o.user_id')->where('o.id', $id)->get()->getRowArray();
    }
}
