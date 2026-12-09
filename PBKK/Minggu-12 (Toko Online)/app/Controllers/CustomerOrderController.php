<?php

namespace App\Controllers;

use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\OrderStatusHistoryModel;
use App\Models\StoreSettingModel;

class CustomerOrderController extends BaseController
{
    public function index()
    {
        $orders = model(OrderModel::class)
            ->where('user_id', (int) session()->get('user_id'))
            ->orderBy('created_at', 'DESC')
            ->findAll();

        return $this->render('orders/index', ['title' => 'Pesanan Saya', 'orders' => $orders]);
    }

    public function show(int $id)
    {
        $order = $this->ownedOrder($id);
        if (! $order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        $settings = model(StoreSettingModel::class);
        return $this->render('orders/show', [
            'title'              => 'Detail Pesanan',
            'order'              => $order,
            'items'              => model(OrderItemModel::class)->where('order_id', $id)->findAll(),
            'statusHistory'      => model(OrderStatusHistoryModel::class)->forOrder($id),
            'paymentAccounts'    => $settings->paymentAccounts(),
            'paymentInstructions' => $settings->setting('payment_instructions'),
        ]);
    }

    public function uploadProof(int $id)
    {
        $rules = [
            'payment_proof' => 'uploaded[payment_proof]|max_size[payment_proof,2048]|ext_in[payment_proof,jpg,jpeg,png,pdf]|mime_in[payment_proof,image/jpg,image/jpeg,image/png,application/pdf]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $file = $this->request->getFile('payment_proof');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'File bukti pembayaran tidak valid.');
        }

        $userId = (int) session()->get('user_id');
        $db = db_connect();
        $db->transBegin();
        $order = $db->query(
            'SELECT * FROM orders WHERE id = ? AND user_id = ? FOR UPDATE',
            [$id, $userId]
        )->getRowArray();

        if (! $order) {
            $db->transRollback();
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }
        if ($order['status'] !== 'pending_payment') {
            $db->transRollback();
            return redirect()->back()->with('error', 'Bukti pembayaran tidak dapat diubah pada status pesanan ini.');
        }

        $directory = FCPATH . 'uploads/payments';
        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Folder penyimpanan bukti pembayaran tidak dapat dibuat.');
        }

        $newName = $file->getRandomName();
        try {
            $file->move($directory, $newName);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal menyimpan bukti pembayaran: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Bukti pembayaran gagal diunggah.');
        }

        $updated = model(OrderModel::class)->update($id, [
            'payment_proof'  => 'uploads/payments/' . $newName,
            'payment_status' => 'submitted',
            'payment_note'   => null,
            'status'         => 'waiting_verification',
        ]);
        $historyRecorded = model(OrderStatusHistoryModel::class)->record(
            $id,
            'pending_payment',
            'waiting_verification',
            $userId,
            'Customer mengunggah bukti pembayaran.'
        );

        if (! $updated || ! $historyRecorded || $db->transStatus() === false) {
            $db->transRollback();
            $newPath = $directory . DIRECTORY_SEPARATOR . $newName;
            if (is_file($newPath)) {
                @unlink($newPath);
            }
            return redirect()->back()->with('error', 'Bukti pembayaran gagal disimpan. Silakan coba lagi.');
        }

        $db->transCommit();
        return redirect()->to(site_url('pesanan/' . $id))->with('success', 'Bukti pembayaran berhasil diunggah dan menunggu verifikasi admin.');
    }

    private function ownedOrder(int $id): ?array
    {
        return model(OrderModel::class)
            ->where('id', $id)
            ->where('user_id', (int) session()->get('user_id'))
            ->first();
    }
}
