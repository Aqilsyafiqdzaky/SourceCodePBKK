<?php

namespace App\Controllers\Warehouse;

use App\Controllers\BaseController;
use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\OrderStatusHistoryModel;

class OrdersController extends BaseController
{
    private const PAID_STATUSES = ['processing', 'shipped', 'completed'];

    public function index()
    {
        $orders = db_connect()->table('orders o')
            ->select('o.*, u.name AS customer_name')
            ->join('users u', 'u.id = o.user_id')
            ->where('o.payment_status', 'verified')
            ->whereIn('o.status', self::PAID_STATUSES)
            ->orderBy('o.created_at', 'ASC')->get()->getResultArray();

        return $this->render('warehouse/orders/index', [
            'title'  => 'Antrean Pengiriman',
            'orders' => $orders,
        ]);
    }

    public function show(int $id)
    {
        $order = $this->orderWithCustomer($id);
        if (! $order || $order['payment_status'] !== 'verified' || ! in_array($order['status'], self::PAID_STATUSES, true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pesanan belum dibayar atau tidak tersedia untuk gudang.');
        }

        return $this->render('warehouse/orders/show', [
            'title'         => 'Detail Pesanan Gudang',
            'order'         => $order,
            'items'         => model(OrderItemModel::class)->where('order_id', $id)->findAll(),
            'statusHistory' => model(OrderStatusHistoryModel::class)->forOrder($id),
        ]);
    }

    public function saveTracking(int $id)
    {
        $tracking = trim((string) $this->request->getPost('tracking_number'));
        if ($tracking === '' || mb_strlen($tracking) > 100) {
            return redirect()->back()->with('error', 'Nomor resi wajib diisi dan maksimal 100 karakter.');
        }

        $actorId = (int) session()->get('user_id');
        $db = db_connect();
        $db->transBegin();
        $order = $db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id])->getRowArray();
        if (! $order || $order['payment_status'] !== 'verified' || $order['status'] !== 'processing') {
            $db->transRollback();
            return redirect()->back()->with('error', 'Nomor resi hanya dapat diinput untuk pesanan terverifikasi yang sedang diproses.');
        }

        $updated = model(OrderModel::class)->update($id, [
            'tracking_number' => $tracking,
            'status'          => 'shipped',
            'shipped_at'      => date('Y-m-d H:i:s'),
        ]);
        $historyRecorded = model(OrderStatusHistoryModel::class)->record(
            $id,
            'processing',
            'shipped',
            $actorId,
            'Nomor resi: ' . $tracking
        );

        if (! $updated || ! $historyRecorded || $db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Nomor resi gagal disimpan. Tidak ada perubahan yang diterapkan.');
        }

        $db->transCommit();
        return redirect()->to(site_url('gudang/pesanan/' . $id))->with('success', 'Nomor resi disimpan. Pesanan ditandai telah dikirim.');
    }

    public function complete(int $id)
    {
        $actorId = (int) session()->get('user_id');
        $db = db_connect();
        $db->transBegin();
        $order = $db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id])->getRowArray();
        if (! $order || $order['payment_status'] !== 'verified' || $order['status'] !== 'shipped') {
            $db->transRollback();
            return redirect()->back()->with('error', 'Hanya pesanan terverifikasi yang sudah dikirim dapat diselesaikan.');
        }

        $updated = model(OrderModel::class)->update($id, [
            'status'       => 'completed',
            'completed_at' => date('Y-m-d H:i:s'),
        ]);
        $historyRecorded = model(OrderStatusHistoryModel::class)->record(
            $id,
            'shipped',
            'completed',
            $actorId,
            'Pesanan ditandai selesai oleh petugas gudang.'
        );

        if (! $updated || ! $historyRecorded || $db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Status selesai gagal disimpan. Tidak ada perubahan yang diterapkan.');
        }

        $db->transCommit();
        return redirect()->to(site_url('gudang/pesanan/' . $id))->with('success', 'Pesanan berhasil ditandai selesai.');
    }

    private function orderWithCustomer(int $id): ?array
    {
        return db_connect()->table('orders o')->select('o.*, u.name AS customer_name, u.email AS customer_email')
            ->join('users u', 'u.id = o.user_id')->where('o.id', $id)->get()->getRowArray();
    }
}
