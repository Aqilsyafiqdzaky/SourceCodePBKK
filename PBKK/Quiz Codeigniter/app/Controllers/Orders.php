<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

class Orders extends BaseController
{
    private function timezone(): \DateTimeZone
    {
        return new \DateTimeZone('Asia/Jakarta');
    }

    // ==========================================
    // MELEPASKAN RESERVASI YANG KEDALUWARSA
    // ==========================================


    private function expirePendingReservations($db, string $nowSql): void
    {
        // Cari pesanan yang sudah melewati batas pembayaran.
        $expiredOrders = $db->query(
            "SELECT id
            FROM orders
            WHERE status IN ('awaiting_payment', 'payment_rejected')
            AND expires_at IS NOT NULL
            AND expires_at <= ?
            ORDER BY id ASC
            FOR UPDATE",
            [$nowSql]
        )->getResultArray();

        foreach ($expiredOrders as $order) {

            $orderId = (int) $order['id'];

            // Ambil seluruh detail tiket pesanan.
            $items = $db->table('order_items')
                ->select('ticket_type_id, quantity')
                ->where('order_id', $orderId)
                ->get()
                ->getResultArray();

            // Kembalikan reservasi setiap jenis tiket.
            foreach ($items as $item) {

                $db->query(
                    "UPDATE ticket_types
                    SET reserved = GREATEST(reserved - ?, 0)
                    WHERE id = ?",
                    [
                        (int) $item['quantity'],
                        (int) $item['ticket_type_id'],
                    ]
                );
            }

            // Ubah status pesanan menjadi expired.
            $db->table('orders')
                ->where('id', $orderId)
                ->update([
                    'status' => 'expired',
                    'updated_at' => $nowSql,
                ]);
        }
    }

    // ==========================================
    // MEMBUAT PESANAN
    // ==========================================

    
public function create()
{
    if (!session()->get('isLoggedIn')) {
        return redirect()->to('/login')
            ->with('error', 'Silakan login untuk memesan tiket.');
    }

    // ==========================================
    // VALIDASI INPUT KERANJANG
    // ==========================================

    $eventIdRaw = $this->request->getPost('event_id');
    $selections = $this->request->getPost('tickets');

    if (
        !is_scalar($eventIdRaw) ||
        !ctype_digit((string) $eventIdRaw) ||
        (int) $eventIdRaw < 1 ||
        !is_array($selections)
    ) {
        return redirect()->back()
            ->with('error', 'Data keranjang tidak valid.');
    }

    $eventId = (int) $eventIdRaw;
    $normalized = [];
    $totalQuantity = 0;

    foreach ($selections as $ticketId => $rawQuantity) {

        if (
            !preg_match('/^\d+$/', (string) $ticketId) ||
            (int) $ticketId < 1 ||
            !is_scalar($rawQuantity) ||
            !preg_match('/^\d+$/', (string) $rawQuantity)
        ) {
            return redirect()->back()
                ->with('error', 'Data pilihan tiket tidak valid.');
        }

        $ticketId = (int) $ticketId;
        $quantity = (int) $rawQuantity;

        // Angka 0 berarti tiket tidak dipilih.
        if ($quantity === 0) {
            continue;
        }

        if ($quantity > 10) {
            return redirect()->back()
                ->with('error', 'Maksimal 10 tiket untuk satu jenis tiket.');
        }

        $normalized[$ticketId] = $quantity;
        $totalQuantity += $quantity;
    }

    if (empty($normalized)) {
        return redirect()->back()
            ->with('error', 'Pilih minimal satu jenis tiket.');
    }

    // Maksimal 10 tiket secara keseluruhan dalam satu pesanan.
    if ($totalQuantity > 10) {
        return redirect()->back()
            ->with('error', 'Maksimal 10 tiket dalam satu pesanan.');
    }

    // ==========================================
    // MULAI TRANSAKSI DATABASE
    // ==========================================

    $db = \Config\Database::connect();

    $now = new \DateTimeImmutable(
        'now',
        $this->timezone()
    );

    $nowSql = $now->format('Y-m-d H:i:s');

    $db->transBegin();

    try {

        // Lepaskan reservasi yang sudah kedaluwarsa.
        $this->expirePendingReservations($db, $nowSql);

        // Kunci semua jenis tiket yang dipilih.
        // Urutan ID dibuat konsisten untuk mengurangi risiko deadlock.
        $ticketIds = array_keys($normalized);

        sort($ticketIds, SORT_NUMERIC);

        $placeholders = implode(
            ',',
            array_fill(0, count($ticketIds), '?')
        );

        $ticketRows = $db->query(
            "SELECT *
             FROM ticket_types
             WHERE id IN ($placeholders)
             ORDER BY id ASC
             FOR UPDATE",
            $ticketIds
        )->getResultArray();

        if (count($ticketRows) !== count($ticketIds)) {
            throw new \RuntimeException(
                'Salah satu jenis tiket tidak ditemukan.'
            );
        }

        $ticketsById = [];

        foreach ($ticketRows as $ticket) {
            $ticketsById[(int) $ticket['id']] = $ticket;
        }

        // ======================================
        // VALIDASI ACARA
        // ======================================

        $event = $db->table('events')
            ->where('id', $eventId)
            ->get()
            ->getRowArray();

        if (!$event || $event['status'] !== 'published') {
            throw new \RuntimeException(
                'Acara tidak tersedia untuk pemesanan.'
            );
        }

        $eventStart = new \DateTimeImmutable(
            $event['start_at'],
            $this->timezone()
        );

        if ($now >= $eventStart) {
            throw new \RuntimeException(
                'Acara sudah dimulai. Pemesanan ditutup.'
            );
        }

        // ======================================
        // VALIDASI SELURUH JENIS TIKET
        // ======================================

        $orderItems = [];
        $reservedUpdates = [];
        $totalCents = 0;

        foreach ($normalized as $ticketId => $quantity) {

            $ticket = $ticketsById[$ticketId];

            // Satu pesanan hanya untuk satu acara.
            if ((int) $ticket['event_id'] !== $eventId) {
                throw new \RuntimeException(
                    'Semua tiket harus berasal dari acara yang sama.'
                );
            }

            if ($ticket['status'] !== 'active') {
                throw new \RuntimeException(
                    'Tiket ' . $ticket['name'] . ' sedang tidak aktif.'
                );
            }

            // Validasi waktu penjualan.
            if ($ticket['sales_start_at']) {

                $salesStart = new \DateTimeImmutable(
                    $ticket['sales_start_at'],
                    $this->timezone()
                );

                if ($now < $salesStart) {
                    throw new \RuntimeException(
                        'Penjualan tiket ' . $ticket['name'] . ' belum dibuka.'
                    );
                }
            }

            if ($ticket['sales_end_at']) {

                $salesEnd = new \DateTimeImmutable(
                    $ticket['sales_end_at'],
                    $this->timezone()
                );

                if ($now > $salesEnd) {
                    throw new \RuntimeException(
                        'Penjualan tiket ' . $ticket['name'] . ' sudah ditutup.'
                    );
                }
            }

            // Hitung kuota tersedia.
            $available = (int) $ticket['quota']
                - (int) $ticket['sold']
                - (int) $ticket['reserved'];

            if ($available < $quantity) {
                throw new \RuntimeException(
                    'Kuota tiket ' . $ticket['name']
                    . ' tidak mencukupi. Tersisa '
                    . max(0, $available) . ' tiket.'
                );
            }

            // Harga dihitung menggunakan satuan sen
            // untuk menghindari kesalahan pembulatan.
            $unitCents = (int) round(
                (float) $ticket['price'] * 100
            );

            if ($unitCents < 0) {
                throw new \RuntimeException(
                    'Harga tiket tidak valid.'
                );
            }

            $subtotalCents = $unitCents * $quantity;

            $totalCents += $subtotalCents;

            // Simpan snapshot informasi tiket.
            $orderItems[] = [
                'ticket_type_id' => $ticketId,
                'event_title' => $event['title'],
                'ticket_name' => $ticket['name'],
                'quantity' => $quantity,
                'unit_price' => number_format(
                    $unitCents / 100,
                    2,
                    '.',
                    ''
                ),
                'subtotal' => number_format(
                    $subtotalCents / 100,
                    2,
                    '.',
                    ''
                ),
                'created_at' => $nowSql,
                'updated_at' => $nowSql,
            ];

            $reservedUpdates[] = [
                'id' => $ticketId,
                'quantity' => $quantity,
            ];
        }

        // ======================================
        // BUAT SATU PESANAN
        // ======================================

        $orderCode = 'TKT-'
            . $now->format('Ymd')
            . '-'
            . strtoupper(bin2hex(random_bytes(4)));

        $expiresAt = $now
            ->modify('+30 minutes')
            ->format('Y-m-d H:i:s');

        $totalAmount = number_format(
            $totalCents / 100,
            2,
            '.',
            ''
        );

        $db->table('orders')->insert([
            'user_id' => session()->get('user_id'),
            'order_code' => $orderCode,
            'total_amount' => $totalAmount,
            'status' => 'awaiting_payment',
            'expires_at' => $expiresAt,
            'created_at' => $nowSql,
            'updated_at' => $nowSql,
        ]);

        $orderId = $db->insertID();

        // ======================================
        // SIMPAN MULTIPLE ORDER ITEMS
        // ======================================

        foreach ($orderItems as &$item) {
            $item['order_id'] = $orderId;
        }

        unset($item);

        $db->table('order_items')->insertBatch($orderItems);

        // ======================================
        // TAMBAHKAN RESERVASI SELURUH TIKET
        // ======================================

        foreach ($reservedUpdates as $reservation) {

            $db->query(
                "UPDATE ticket_types
                 SET reserved = reserved + ?
                 WHERE id = ?",
                [
                    $reservation['quantity'],
                    $reservation['id'],
                ]
            );
        }

        if (!$db->transStatus()) {
            throw new \RuntimeException(
                'Transaksi database gagal.'
            );
        }

        $db->transCommit();

        return redirect()->to('/orders/' . $orderCode)
            ->with('success', 'Pesanan berhasil dibuat.');

    } catch (\Throwable $e) {

        $db->transRollback();

        log_message(
            'error',
            'Order creation failed: ' . $e->getMessage()
        );

        return redirect()->back()
            ->withInput()
            ->with(
                'error',
                $e instanceof \RuntimeException
                    ? $e->getMessage()
                    : 'Terjadi kesalahan saat membuat pesanan.'
            );
    }
}


    // ==========================================
    // UPLOAD BUKTI PEMBAYARAN
    // ==========================================

    public function submitPayment($orderCode)
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        $file = $this->request->getFile('proof');

        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return redirect()->back()
                ->with('error', 'Silakan pilih bukti pembayaran.');
        }

        $mime = $file->getMimeType();

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (
            !$file->isValid() ||
            !isset($allowedTypes[$mime]) ||
            $file->getSize() > 2 * 1024 * 1024
        ) {
            return redirect()->back()
                ->with(
                    'error',
                    'Bukti pembayaran harus JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.'
                );
        }

        $db = \Config\Database::connect();

        $now = new \DateTimeImmutable(
            'now',
            $this->timezone()
        );

        $nowSql = $now->format('Y-m-d H:i:s');

        $savedPath = null;

        $db->transBegin();

        try {

            // Periksa dan lepaskan reservasi kedaluwarsa.
            $this->expirePendingReservations($db, $nowSql);

            // Kunci pesanan milik pengguna.
            $order = $db->query(
                "SELECT *
                 FROM orders
                 WHERE order_code = ?
                 AND user_id = ?
                 FOR UPDATE",
                [
                    $orderCode,
                    session()->get('user_id'),
                ]
            )->getRowArray();

            if (!$order) {
                throw new \RuntimeException(
                    'Pesanan tidak ditemukan.'
                );
            }

            if (
                !in_array(
                    $order['status'],
                    ['awaiting_payment', 'payment_rejected'],
                    true
                )
            ) {
                throw new \RuntimeException(
                    'Pesanan ini tidak dapat menerima pembayaran baru.'
                );
            }

            if (
                $order['expires_at'] &&
                $nowSql >= $order['expires_at']
            ) {
                throw new \RuntimeException(
                    'Waktu pembayaran sudah berakhir.'
                );
            }

            // Cegah pengiriman bukti ganda.
            $pendingPayment = $db->table('payments')
                ->where('order_id', $order['id'])
                ->where('status', 'pending')
                ->countAllResults();

            if ($pendingPayment > 0) {
                throw new \RuntimeException(
                    'Bukti pembayaran sebelumnya masih menunggu verifikasi admin.'
                );
            }

            // Buat folder penyimpanan privat.
            $uploadDirectory = WRITEPATH
                . 'uploads'
                . DIRECTORY_SEPARATOR
                . 'payment_proofs';

            if (!is_dir($uploadDirectory)) {
                if (!mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
                    throw new \RuntimeException(
                        'Folder penyimpanan bukti pembayaran gagal dibuat.'
                    );
                }
            }

            // Nama file acak dan ekstensi berdasarkan MIME.
            $fileName = bin2hex(random_bytes(16))
                . '.'
                . $allowedTypes[$mime];

            $file->move($uploadDirectory, $fileName);

            $savedPath = $uploadDirectory
                . DIRECTORY_SEPARATOR
                . $fileName;

            // Simpan data pembayaran.
            $db->table('payments')->insert([
                'order_id' => $order['id'],
                'payment_method' => 'bank_transfer',
                'amount' => $order['total_amount'],
                'proof_path' => $fileName,
                'status' => 'pending',
                'created_at' => $nowSql,
                'updated_at' => $nowSql,
            ]);

            // Reservasi dipertahankan sampai keputusan admin.
            $db->table('orders')
                ->where('id', $order['id'])
                ->update([
                    'status' => 'payment_submitted',
                    'expires_at' => null,
                    'updated_at' => $nowSql,
                ]);

            if (!$db->transStatus()) {
                throw new \RuntimeException(
                    'Gagal menyimpan data pembayaran.'
                );
            }

            $db->transCommit();

            return redirect()->to('/orders/' . $orderCode)
                ->with(
                    'success',
                    'Bukti pembayaran berhasil dikirim dan menunggu verifikasi admin.'
                );

        } catch (\Throwable $e) {

            $db->transRollback();

            if ($savedPath && is_file($savedPath)) {
                unlink($savedPath);
            }

            log_message(
                'error',
                'Payment submission failed: ' . $e->getMessage()
            );

            return redirect()->back()
                ->with(
                    'error',
                    $e instanceof \RuntimeException
                        ? $e->getMessage()
                        : 'Terjadi kesalahan saat mengirim pembayaran.'
                );
        }
    }

    // ==========================================
    // DETAIL PESANAN
    // ==========================================

    public function show($orderCode)
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        $db = \Config\Database::connect();

        $now = new \DateTimeImmutable('now', $this->timezone());
        $nowSql = $now->format('Y-m-d H:i:s');

        $db->transBegin();

        try {
            $this->expirePendingReservations($db, $nowSql);
            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'Order expiry failed: ' . $e->getMessage());

            return redirect()->to('/dashboard')
                ->with('error', 'Pesanan belum dapat diperiksa. Silakan coba lagi.');
        }

        // Pesanan hanya bisa dilihat oleh pemiliknya.
        $order = $db->table('orders')
            ->where('order_code', $orderCode)
            ->where('user_id', session()->get('user_id'))
            ->get()
            ->getRowArray();

        if (!$order) {
            throw PageNotFoundException::forPageNotFound(
                'Pesanan tidak ditemukan.'
            );
        }

        // Ambil detail pesanan
        $items = $db->table('order_items')
            ->where('order_id', $order['id'])
            ->get()
            ->getResultArray();

        // Ambil riwayat pembayaran SEBELUM return view
        $paymentHistory = $db->table('payments')
            ->where('order_id', $order['id'])
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        // Tampilkan halaman detail pesanan
        return view('public/order', [
            'title' => 'Detail Pesanan',
            'order' => $order,
            'items' => $items,
            'paymentHistory' => $paymentHistory,
        ]);

        $paymentHistory = $db->table('payments')
            ->where('order_id', $order['id'])
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();
    }

    // ==========================================
    // MEMBATALKAN PESANAN
    // ==========================================

    public function cancel($orderCode)
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        $db = \Config\Database::connect();

        $now = new \DateTimeImmutable('now', $this->timezone());
        $nowSql = $now->format('Y-m-d H:i:s');

        $db->transBegin();

        try {

            $this->expirePendingReservations($db, $nowSql);

            $order = $db->query(
                "SELECT *
                 FROM orders
                 WHERE order_code = ?
                 AND user_id = ?
                 FOR UPDATE",
                [
                    $orderCode,
                    session()->get('user_id'),
                ]
            )->getRowArray();

            if (
                    !$order ||
                    !in_array(
                        $order['status'],
                        ['awaiting_payment', 'payment_rejected'],
                        true
                    )
                ) {
                $db->transRollback();

                return redirect()->back()
                    ->with('error', 'Pesanan tidak ditemukan atau tidak dapat dibatalkan.');
            }

            $items = $db->table('order_items')
                ->where('order_id', $order['id'])
                ->get()
                ->getResultArray();

            foreach ($items as $item) {
                $db->query(
                    "UPDATE ticket_types
                     SET reserved = GREATEST(reserved - ?, 0)
                     WHERE id = ?",
                    [
                        (int) $item['quantity'],
                        (int) $item['ticket_type_id'],
                    ]
                );
            }

            $db->table('orders')
                ->where('id', $order['id'])
                ->update([
                    'status' => 'cancelled',
                    'updated_at' => $nowSql,
                ]);

            if (!$db->transStatus()) {
                throw new \RuntimeException('Pembatalan pesanan gagal.');
            }

            $db->transCommit();

            return redirect()->to('/orders/' . $orderCode)
                ->with('success', 'Pesanan berhasil dibatalkan.');

        } catch (Throwable $e) {

            $db->transRollback();

            log_message('error', 'Order cancellation failed: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Gagal membatalkan pesanan.');
        }
    }
}
