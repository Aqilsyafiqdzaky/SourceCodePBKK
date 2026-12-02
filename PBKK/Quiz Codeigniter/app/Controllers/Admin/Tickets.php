<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Throwable;

class Tickets extends BaseController
{
    // ==========================================
    // HALAMAN QR SCANNER
    // ==========================================

    public function scanner()
    {
        return view('admin/tickets/scanner', [
            'title' => 'Validasi E-ticket',
        ]);
    }

    // ==========================================
    // PROSES CHECK-IN
    // ==========================================

    public function checkIn()
    {
        $token = trim(
            (string) $this->request->getPost('qr_token')
        );

        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return redirect()->to('/admin/tickets/scanner')
                ->with('scan_result', [
                    'type' => 'danger',
                    'message' => 'Format QR Code tidak valid.',
                ]);
        }

        $db = \Config\Database::connect();

        $now = new \DateTimeImmutable(
            'now',
            new \DateTimeZone('Asia/Jakarta')
        );

        $nowSql = $now->format('Y-m-d H:i:s');

        $db->transBegin();

        try {

            // Cari dan kunci tiket berdasarkan token.
            $ticket = $db->query(
                "SELECT
                    tickets.id,
                    tickets.ticket_code,
                    tickets.status,
                    tickets.checked_in_at,
                    orders.order_code,
                    orders.status AS order_status,
                    order_items.event_title,
                    order_items.ticket_name
                 FROM tickets
                 JOIN order_items
                    ON order_items.id = tickets.order_item_id
                 JOIN orders
                    ON orders.id = order_items.order_id
                 WHERE tickets.qr_token = ?
                 FOR UPDATE",
                [$token]
            )->getRowArray();

            if (!$ticket) {
                throw new \RuntimeException(
                    'QR Code tidak terdaftar di sistem TIKETIN.'
                );
            }

            // Tiket harus berasal dari pesanan yang telah dibayar.
            if ($ticket['order_status'] !== 'paid') {
                throw new \RuntimeException(
                    'Pesanan belum memiliki status pembayaran yang sah.'
                );
            }

            // Cegah penggunaan tiket berulang kali.
            if ($ticket['status'] === 'used') {

                $usedAt = $ticket['checked_in_at']
                    ? date(
                        'd M Y, H:i:s',
                        strtotime($ticket['checked_in_at'])
                    )
                    : 'waktu tidak tersedia';

                $db->transRollback();

                return redirect()->to('/admin/tickets/scanner')
                    ->with('scan_result', [
                        'type' => 'warning',
                        'message' => 'Tiket ini sudah pernah digunakan pada ' . $usedAt . '.',
                        'ticket' => $ticket,
                    ]);
            }

            if ($ticket['status'] !== 'valid') {
                throw new \RuntimeException(
                    'Status tiket tidak valid.'
                );
            }

            // Tandai tiket telah digunakan.
            $db->table('tickets')
                ->where('id', $ticket['id'])
                ->where('status', 'valid')
                ->update([
                    'status' => 'used',
                    'checked_in_at' => $nowSql,
                    'checked_in_by' => session()->get('user_id'),
                ]);

            if ($db->affectedRows() !== 1) {
                throw new \RuntimeException(
                    'Tiket gagal divalidasi. Silakan pindai ulang.'
                );
            }

            if (!$db->transStatus()) {
                throw new \RuntimeException(
                    'Transaksi check-in gagal.'
                );
            }

            $db->transCommit();

            return redirect()->to('/admin/tickets/scanner')
                ->with('scan_result', [
                    'type' => 'success',
                    'message' => 'Check-in berhasil. Tiket dinyatakan valid.',
                    'ticket' => $ticket,
                ]);

        } catch (Throwable $e) {

            $db->transRollback();

            log_message(
                'error',
                'Ticket check-in failed: ' . $e->getMessage()
            );

            return redirect()->to('/admin/tickets/scanner')
                ->with('scan_result', [
                    'type' => 'danger',
                    'message' => $e instanceof \RuntimeException
                        ? $e->getMessage()
                        : 'Terjadi kesalahan ketika memvalidasi tiket.',
                ]);
        }
    }
}
