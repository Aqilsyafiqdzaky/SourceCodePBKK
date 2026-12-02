<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventModel;
use App\Models\TicketTypeModel;

class TicketTypes extends BaseController
{
    protected $eventModel;
    protected $ticketTypeModel;

    public function __construct()
    {
        $this->eventModel = new EventModel();
        $this->ticketTypeModel = new TicketTypeModel();
    }

    // ==========================================
    // DAFTAR JENIS TIKET
    // ==========================================

    public function index($eventId)
    {
        $event = $this->eventModel->find((int) $eventId);

        if (!$event) {
            return redirect()->to('/admin/events')
                ->with('error', 'Acara tidak ditemukan.');
        }

        $ticketTypes = $this->ticketTypeModel
            ->where('event_id', (int) $eventId)
            ->orderBy('price', 'ASC')
            ->findAll();

        return view('admin/ticket_types/index', [
            'title' => 'Manajemen Jenis Tiket',
            'event' => $event,
            'ticketTypes' => $ticketTypes,
        ]);
    }

    // ==========================================
    // TAMBAH JENIS TIKET
    // ==========================================

    public function create($eventId)
    {
        $event = $this->eventModel->find((int) $eventId);

        if (!$event) {
            return redirect()->to('/admin/events')
                ->with('error', 'Acara tidak ditemukan.');
        }

        return $this->saveTicketType((int) $eventId);
    }

    // ==========================================
    // EDIT JENIS TIKET
    // ==========================================

    public function edit($id)
    {
        $ticketType = $this->ticketTypeModel->find((int) $id);

        if (!$ticketType) {
            return redirect()->to('/admin/events')
                ->with('error', 'Jenis tiket tidak ditemukan.');
        }

        return $this->saveTicketType(
            (int) $ticketType['event_id'],
            $ticketType
        );
    }

    // ==========================================
    // PROSES SIMPAN TIKET
    // ==========================================

    private function saveTicketType(
        int $eventId,
        ?array $ticketType = null
    ) {
        $event = $this->eventModel->find($eventId);

        if (!$event) {
            return redirect()->to('/admin/events')
                ->with('error', 'Acara tidak ditemukan.');
        }

        $data = [
            'title' => $ticketType
                ? 'Edit Jenis Tiket'
                : 'Tambah Jenis Tiket',
            'event' => $event,
            'ticketType' => $ticketType,
            'validation' => null,
        ];

        if (strtolower($this->request->getMethod()) !== 'post') {
            return view('admin/ticket_types/form', $data);
        }

        $rules = [
            'name' => 'required|min_length[2]|max_length[100]',
            'description' => 'permit_empty',
            'price' => 'required|numeric|greater_than_equal_to[0]',
            'quota' => 'required|integer|greater_than[0]',
            'sales_start_at' => 'permit_empty',
            'sales_end_at' => 'permit_empty',
            'status' => 'required|in_list[active,inactive]',
        ];

        if (!$this->validate($rules)) {
            $data['validation'] = $this->validator;
            return view('admin/ticket_types/form', $data);
        }

        // ======================================
        // VALIDASI TANGGAL PENJUALAN
        // ======================================

        $startInput = trim((string) $this->request->getPost('sales_start_at'));
        $endInput = trim((string) $this->request->getPost('sales_end_at'));

        $startDate = null;
        $endDate = null;
        $invalidDate = false;

        if ($startInput !== '') {
            $startDate = \DateTime::createFromFormat(
                '!Y-m-d\TH:i',
                $startInput
            );

            $errors = \DateTime::getLastErrors();

            if (
                !$startDate ||
                ($errors !== false &&
                ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            ) {
                $invalidDate = true;
            }
        }

        if ($endInput !== '') {
            $endDate = \DateTime::createFromFormat(
                '!Y-m-d\TH:i',
                $endInput
            );

            $errors = \DateTime::getLastErrors();

            if (
                !$endDate ||
                ($errors !== false &&
                ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            ) {
                $invalidDate = true;
            }
        }

        if (
            $invalidDate ||
            ($startDate && $endDate && $endDate <= $startDate)
        ) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Periode penjualan tidak valid. Waktu selesai harus setelah waktu mulai.');
        }

        // ======================================
        // VALIDASI KUOTA
        // ======================================

        $quota = (int) $this->request->getPost('quota');

        $sold = (int) ($ticketType['sold'] ?? 0);
        $reserved = (int) ($ticketType['reserved'] ?? 0);

        if ($quota < ($sold + $reserved)) {
            return redirect()->back()
                ->withInput()
                ->with(
                    'error',
                    'Kuota tidak boleh lebih kecil dari jumlah tiket terjual dan dipesan.'
                );
        }

        // ======================================
        // SIMPAN DATA
        // ======================================

        $ticketData = [
            'event_id' => $eventId,
            'name' => trim($this->request->getPost('name')),
            'description' => trim(
                (string) $this->request->getPost('description')
            ),
            'price' => number_format(
                (float) $this->request->getPost('price'),
                2,
                '.',
                ''
            ),
            'quota' => $quota,
            'sales_start_at' => $startDate
                ? $startDate->format('Y-m-d H:i:s')
                : null,
            'sales_end_at' => $endDate
                ? $endDate->format('Y-m-d H:i:s')
                : null,
            'status' => $this->request->getPost('status'),
        ];

        if ($ticketType) {
            $this->ticketTypeModel->update(
                $ticketType['id'],
                $ticketData
            );

            return redirect()
                ->to('/admin/events/' . $eventId . '/ticket-types')
                ->with('success', 'Jenis tiket berhasil diperbarui.');
        }

        $ticketData['sold'] = 0;
        $ticketData['reserved'] = 0;

        $this->ticketTypeModel->insert($ticketData);

        return redirect()
            ->to('/admin/events/' . $eventId . '/ticket-types')
            ->with('success', 'Jenis tiket berhasil ditambahkan.');
    }

    // ==========================================
    // HAPUS JENIS TIKET
    // ==========================================

    public function delete($id)
    {
        $ticketType = $this->ticketTypeModel->find((int) $id);

        if (!$ticketType) {
            return redirect()->to('/admin/events')
                ->with('error', 'Jenis tiket tidak ditemukan.');
        }

        $db = \Config\Database::connect();

        $hasOrders = $db->table('order_items')
            ->where('ticket_type_id', $id)
            ->countAllResults();

        if ($hasOrders > 0) {
            return redirect()
                ->to('/admin/events/' . $ticketType['event_id'] . '/ticket-types')
                ->with('error', 'Jenis tiket memiliki riwayat pemesanan dan tidak dapat dihapus.');
        }

        $this->ticketTypeModel->delete($id);

        return redirect()
            ->to('/admin/events/' . $ticketType['event_id'] . '/ticket-types')
            ->with('success', 'Jenis tiket berhasil dihapus.');
    }
}