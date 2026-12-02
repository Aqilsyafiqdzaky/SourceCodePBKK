<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

class Payments extends BaseController
{
    // ==========================================
    // DAFTAR PEMBAYARAN
    // ==========================================

    public function index()
    {
        $db = \Config\Database::connect();

        $payments = $db->table('payments')
            ->select([
                'payments.*',
                'orders.order_code',
                'orders.status AS order_status',
                'users.name AS user_name',
                'users.email AS user_email',
            ])
            ->join('orders', 'orders.id = payments.order_id')
            ->join('users', 'users.id = orders.user_id')
            ->orderBy('payments.created_at', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/payments/index', [
            'title' => 'Verifikasi Pembayaran',
            'payments' => $payments,
        ]);
    }

    // ==========================================
    // MENAMPILKAN BUKTI PEMBAYARAN PRIVAT
    // ==========================================

    public function proof($id)
    {
        $db = \Config\Database::connect();

        $payment = $db->table('payments')
            ->where('id', (int) $id)
            ->get()
            ->getRowArray();

        if (!$payment || !$payment['proof_path']) {
            throw PageNotFoundException::forPageNotFound(
                'Bukti pembayaran tidak ditemukan.'
            );
        }

        $fileName = basename($payment['proof_path']);

        $path = WRITEPATH
            . 'uploads'
            . DIRECTORY_SEPARATOR
            . 'payment_proofs'
            . DIRECTORY_SEPARATOR
            . $fileName;

        if (!is_file($path)) {
            throw PageNotFoundException::forPageNotFound(
                'File bukti pembayaran tidak ditemukan.'
            );
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        ];

        if (!isset($mimeTypes[$extension])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setHeader('Content-Type', $mimeTypes[$extension])
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader(
                'Content-Disposition',
                'inline; filename="payment-proof.' . $extension . '"'
            )
            ->setBody(file_get_contents($path));
    }

    // ==========================================
    // MENYETUJUI PEMBAYARAN
    // ==========================================

    public function approve($id)
    {
        return $this->reviewPayment((int) $id, 'verified');
    }

    // ==========================================
    // MENOLAK PEMBAYARAN
    // ==========================================

    public function reject($id)
    {
        return $this->reviewPayment((int) $id, 'rejected');
    }

    // ==========================================
    // PROSES VERIFIKASI
    // ==========================================

    private function reviewPayment(int $id, string $decision)
    {
        $db = \Config\Database::connect();

        $now = new \DateTimeImmutable(
            'now',
            new \DateTimeZone('Asia/Jakarta')
        );

        $nowSql = $now->format('Y-m-d H:i:s');

        $notes = trim((string) $this->request->getPost('notes'));

        if ($decision === 'rejected' && $notes === '') {
            return redirect()->back()
                ->with('error', 'Alasan penolakan wajib diisi.');
        }

        if ($notes !== '' && strlen($notes) > 2000) {
            return redirect()->back()
                ->with('error', 'Catatan maksimal 2000 karakter.');
        }

        $db->transBegin();

        try {

            // Kunci pembayaran.
            $payment = $db->query(
                "SELECT *
                 FROM payments
                 WHERE id = ?
                 FOR UPDATE",
                [$id]
            )->getRowArray();

            if (!$payment || $payment['status'] !== 'pending') {
                throw new \RuntimeException(
                    'Pembayaran tidak ditemukan atau sudah diverifikasi.'
                );
            }

            // Kunci pesanan.
            $order = $db->query(
                "SELECT *
                 FROM orders
                 WHERE id = ?
                 FOR UPDATE",
                [$payment['order_id']]
            )->getRowArray();

            if (
                !$order ||
                $order['status'] !== 'payment_submitted'
            ) {
                throw new \RuntimeException(
                    'Status pesanan tidak memungkinkan verifikasi.'
                );
            }

            // Periksa kesesuaian nominal pembayaran.
            $paymentCents = (int) round(
                (float) $payment['amount'] * 100
            );

            $orderCents = (int) round(
                (float) $order['total_amount'] * 100
            );

            if ($paymentCents !== $orderCents) {
                throw new \RuntimeException(
                    'Nominal pembayaran tidak sesuai dengan total pesanan.'
                );
            }

            // ======================================
            // PEMBAYARAN DISETUJUI
            // ======================================

            if ($decision === 'verified') {

                $items = $db->table('order_items')
                    ->where('order_id', $order['id'])
                    ->orderBy('ticket_type_id', 'ASC')
                    ->get()
                    ->getResultArray();

                if (empty($items)) {
                    throw new \RuntimeException(
                        'Detail pesanan tidak ditemukan.'
                    );
                }

                // Kunci semua jenis tiket dalam urutan ID.
                $ticketIds = array_values(array_unique(
                    array_column($items, 'ticket_type_id')
                ));

                $ticketIds = array_map('intval', $ticketIds);

                sort($ticketIds, SORT_NUMERIC);

                $placeholders = implode(
                    ',',
                    array_fill(0, count($ticketIds), '?')
                );

                $lockedTickets = $db->query(
                    "SELECT id
                     FROM ticket_types
                     WHERE id IN ($placeholders)
                     ORDER BY id ASC
                     FOR UPDATE",
                    $ticketIds
                )->getResultArray();

                if (count($lockedTickets) !== count($ticketIds)) {
                    throw new \RuntimeException(
                        'Data jenis tiket tidak lengkap.'
                    );
                }

                // Pindahkan kuota reserved menjadi sold.
                foreach ($items as $item) {

                    $quantity = (int) $item['quantity'];
                    $ticketId = (int) $item['ticket_type_id'];

                    $db->query(
                        "UPDATE ticket_types
                         SET reserved = reserved - ?,
                             sold = sold + ?
                         WHERE id = ?
                         AND reserved >= ?
                         AND sold + ? <= quota",
                        [
                            $quantity,
                            $quantity,
                            $ticketId,
                            $quantity,
                            $quantity,
                        ]
                    );

                    if ($db->affectedRows() !== 1) {
                        throw new \RuntimeException(
                            'Gagal memperbarui kuota tiket.'
                        );
                    }
                }

                
                // ======================================
                // GENERATE E-TICKET INDIVIDUAL
                // ======================================

                $newTickets = [];

                foreach ($items as $item) {

                    $quantity = (int) $item['quantity'];

                    for ($i = 0; $i < $quantity; $i++) {

                        $ticketCode = 'TKT-'
                            . $now->format('Ymd')
                            . '-'
                            . strtoupper(bin2hex(random_bytes(5)));

                        $qrToken = bin2hex(random_bytes(32));

                        $newTickets[] = [
                            'order_item_id' => (int) $item['id'],
                            'ticket_code' => $ticketCode,
                            'qr_token' => $qrToken,
                            'status' => 'valid',
                            'checked_in_at' => null,
                            'checked_in_by' => null,
                            'created_at' => $nowSql,
                        ];
                    }
                }

                if (!empty($newTickets)) {
                    $db->table('tickets')->insertBatch($newTickets);
                }

                $db->table('payments')
                    ->where('id', $id)
                    ->update([
                        'status' => 'verified',
                        'verified_by' => session()->get('user_id'),
                        'verified_at' => $nowSql,
                        'notes' => $notes ?: null,
                        'updated_at' => $nowSql,
                    ]);

                $db->table('orders')
                    ->where('id', $order['id'])
                    ->update([
                        'status' => 'paid',
                        'expires_at' => null,
                        'updated_at' => $nowSql,
                    ]);
            }

            // ======================================
            // PEMBAYARAN DITOLAK
            // ======================================

            else {

                $newExpiry = $now
                    ->modify('+30 minutes')
                    ->format('Y-m-d H:i:s');

                $db->table('payments')
                    ->where('id', $id)
                    ->update([
                        'status' => 'rejected',
                        'verified_by' => session()->get('user_id'),
                        'verified_at' => $nowSql,
                        'notes' => $notes,
                        'updated_at' => $nowSql,
                    ]);

                // Reservasi tetap ditahan selama 30 menit
                // agar pengguna dapat mengunggah bukti ulang.
                $db->table('orders')
                    ->where('id', $order['id'])
                    ->update([
                        'status' => 'payment_rejected',
                        'expires_at' => $newExpiry,
                        'updated_at' => $nowSql,
                    ]);
            }

            if (!$db->transStatus()) {
                throw new \RuntimeException(
                    'Transaksi verifikasi gagal.'
                );
            }

            $db->transCommit();

            $message = $decision === 'verified'
                ? 'Pembayaran berhasil diverifikasi. Tiket sudah tercatat terjual.'
                : 'Pembayaran ditolak. Pengguna dapat mengunggah ulang bukti dalam 30 menit.';

            return redirect()->to('/admin/payments')
                ->with('success', $message);

        } catch (Throwable $e) {

            $db->transRollback();

            log_message(
                'error',
                'Payment verification failed: ' . $e->getMessage()
            );

            return redirect()->back()
                ->with(
                    'error',
                    $e instanceof \RuntimeException
                        ? $e->getMessage()
                        : 'Gagal memproses verifikasi pembayaran.'
                );
        }
    }
}
