<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use DateTimeImmutable;
use DateTimeZone;

class Reports extends BaseController
{
    private function getPeriod(): array
    {
        $timezone = new DateTimeZone('Asia/Jakarta');
        $today = new DateTimeImmutable('today', $timezone);

        $defaultFrom = $today
            ->modify('first day of this month')
            ->format('Y-m-d');

        $defaultTo = $today->format('Y-m-d');

        $from = trim((string) $this->request->getGet('from'));
        $to = trim((string) $this->request->getGet('to'));

        $validDate = static function (string $value): bool {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            $errors = DateTimeImmutable::getLastErrors();

            return $date !== false
                && $date->format('Y-m-d') === $value
                && (
                    $errors === false ||
                    ($errors['warning_count'] === 0 &&
                     $errors['error_count'] === 0)
                );
        };

        if (!$validDate($from)) {
            $from = $defaultFrom;
        }

        if (!$validDate($to)) {
            $to = $defaultTo;
        }

        if ($from > $to) {
            $from = $defaultFrom;
            $to = $defaultTo;
        }

        $fromDate = new DateTimeImmutable($from, $timezone);
        $toDate = new DateTimeImmutable($to, $timezone);

        // Maksimal rentang laporan satu tahun.
        if ($fromDate->diff($toDate)->days > 366) {
            $from = $defaultFrom;
            $to = $defaultTo;
        }

        return [
            'from' => $from,
            'to' => $to,
            'start' => $from . ' 00:00:00',
            'end' => (new DateTimeImmutable($to, $timezone))
                ->modify('+1 day')
                ->format('Y-m-d 00:00:00'),
        ];
    }

    private function verifiedOrderSubquery(): string
    {
        return "SELECT order_id
                FROM payments
                WHERE status = 'verified'
                AND verified_at >= ?
                AND verified_at < ?";
    }

    // ==========================================
    // DASHBOARD LAPORAN
    // ==========================================

    public function index()
    {
        $db = \Config\Database::connect();

        $period = $this->getPeriod();

        $start = $period['start'];
        $end = $period['end'];

        // ======================================
        // RINGKASAN TRANSAKSI
        // ======================================

        $summary = $db->query(
            "SELECT
                COUNT(*) AS total_orders,
                COALESCE(SUM(total_amount), 0) AS revenue
             FROM orders
             WHERE status = 'paid'
             AND id IN (
                {$this->verifiedOrderSubquery()}
             )",
            [$start, $end]
        )->getRowArray();

        // ======================================
        // JUMLAH TIKET TERJUAL
        // ======================================

        $ticketSummary = $db->query(
            "SELECT
                COALESCE(SUM(oi.quantity), 0) AS total_tickets
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             WHERE o.status = 'paid'
             AND o.id IN (
                {$this->verifiedOrderSubquery()}
             )",
            [$start, $end]
        )->getRowArray();

        // ======================================
        // DATA PENGGUNA
        // ======================================

        $totalUsers = $db->table('users')
            ->where('role', 'user')
            ->where('is_active', 1)
            ->countAllResults();

        // ======================================
        // PEMBAYARAN MENUNGGU VERIFIKASI
        // ======================================

        $pendingPayments = $db->table('payments')
            ->where('status', 'pending')
            ->countAllResults();

        // ======================================
        // PENJUALAN HARIAN
        // ======================================

        $dailySales = $db->query(
            "SELECT
                DATE(p.verified_at) AS sales_date,
                COUNT(DISTINCT o.id) AS total_orders,
                COALESCE(SUM(o.total_amount), 0) AS revenue
             FROM payments p
             JOIN orders o ON o.id = p.order_id
             WHERE p.status = 'verified'
             AND o.status = 'paid'
             AND p.verified_at >= ?
             AND p.verified_at < ?
             GROUP BY DATE(p.verified_at)
             ORDER BY sales_date ASC",
            [$start, $end]
        )->getResultArray();

        // ======================================
        // PENJUALAN BERDASARKAN ACARA
        // ======================================

        $eventSales = $db->query(
            "SELECT
                oi.event_title,
                SUM(oi.quantity) AS tickets_sold,
                SUM(oi.subtotal) AS revenue
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             WHERE o.status = 'paid'
             AND o.id IN (
                {$this->verifiedOrderSubquery()}
             )
             GROUP BY oi.event_title
             ORDER BY revenue DESC
             LIMIT 10",
            [$start, $end]
        )->getResultArray();

        // ======================================
        // TRANSAKSI TERBARU
        // ======================================

        $recentTransactions = $db->query(
            "SELECT
                o.order_code,
                o.total_amount,
                o.updated_at,
                u.name AS customer_name,
                u.email AS customer_email
             FROM orders o
             JOIN users u ON u.id = o.user_id
             WHERE o.status = 'paid'
             AND o.id IN (
                {$this->verifiedOrderSubquery()}
             )
             ORDER BY o.updated_at DESC
             LIMIT 10",
            [$start, $end]
        )->getResultArray();

        // ======================================
        // DATA UNTUK VIEW
        // ======================================

        return view('admin/reports/index', [
            'title' => 'Laporan Penjualan',
            'period' => $period,
            'summary' => $summary,
            'ticketSummary' => $ticketSummary,
            'totalUsers' => $totalUsers,
            'pendingPayments' => $pendingPayments,
            'dailySales' => $dailySales,
            'eventSales' => $eventSales,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    // ==========================================
    // EXPORT LAPORAN CSV
    // ==========================================

    public function export()
    {
        $db = \Config\Database::connect();

        $period = $this->getPeriod();

        $data = $db->query(
            "SELECT
                o.order_code,
                u.name AS customer_name,
                u.email AS customer_email,
                o.total_amount,
                p.verified_at,
                GROUP_CONCAT(
                    CONCAT(oi.ticket_name, ' x', oi.quantity)
                    ORDER BY oi.id
                    SEPARATOR '; '
                ) AS ticket_details
             FROM orders o
             JOIN users u ON u.id = o.user_id
             JOIN payments p
                ON p.order_id = o.id
                AND p.status = 'verified'
             JOIN order_items oi ON oi.order_id = o.id
             WHERE o.status = 'paid'
             AND p.verified_at >= ?
             AND p.verified_at < ?
             GROUP BY
                o.id,
                o.order_code,
                u.name,
                u.email,
                o.total_amount,
                p.verified_at
             ORDER BY p.verified_at DESC",
            [$period['start'], $period['end']]
        )->getResultArray();

        // Membuat CSV di memory.
        $stream = fopen('php://temp', 'r+');

        // UTF-8 BOM agar Excel membaca karakter Indonesia dengan baik.
        fwrite($stream, "\xEF\xBB\xBF");

        fputcsv($stream, [
            'Kode Pesanan',
            'Nama Pengguna',
            'Email',
            'Detail Tiket',
            'Total Pembayaran',
            'Tanggal Verifikasi',
        ], ',', '"', '', "\r\n");

        foreach ($data as $row) {

            // Cegah formula injection ketika CSV dibuka di Excel.
            $safeText = static function ($value): string {
                $value = (string) $value;

                if (preg_match('/^[\s]*[=+\-@]/', $value)) {
                    return "'" . $value;
                }

                return $value;
            };

            fputcsv($stream, [
                $safeText($row['order_code']),
                $safeText($row['customer_name']),
                $safeText($row['customer_email']),
                $safeText($row['ticket_details']),
                $row['total_amount'],
                $row['verified_at'],
            ], ',', '"', '', "\r\n");
        }

        rewind($stream);

        $csv = stream_get_contents($stream);

        fclose($stream);

        $filename = 'laporan-tiketin-'
            . $period['from']
            . '-'
            . $period['to']
            . '.csv';

        return $this->response->download(
            $filename,
            $csv,
            true
        );
    }
}
