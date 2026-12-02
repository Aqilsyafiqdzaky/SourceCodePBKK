<?php

namespace App\Controllers;

use App\Models\OrderItemModel;
use App\Models\OrderModel;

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
        if (!$order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        return $this->render('orders/show', [
            'title' => 'Detail Pesanan',
            'order' => $order,
            'items' => model(OrderItemModel::class)->where('order_id', $id)->findAll(),
        ]);
    }

    public function uploadProof(int $id)
    {
        $order = $this->ownedOrder($id);
        if (!$order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }
        if (!in_array($order['status'], ['pending_payment'], true)) {
            return redirect()->back()->with('error', 'Bukti pembayaran tidak dapat diubah pada status pesanan ini.');
        }

        $rules = [
            'payment_proof' => 'uploaded[payment_proof]|max_size[payment_proof,2048]|ext_in[payment_proof,jpg,jpeg,png,pdf]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $file = $this->request->getFile('payment_proof');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'File bukti pembayaran tidak valid.');
        }

        $directory = FCPATH . 'uploads/payments';
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        $newName = $file->getRandomName();
        $file->move($directory, $newName);

        model(OrderModel::class)->update($id, [
            'payment_proof' => 'uploads/payments/' . $newName,
            'payment_status' => 'submitted',
            'payment_note' => null,
            'status' => 'waiting_verification',
        ]);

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
