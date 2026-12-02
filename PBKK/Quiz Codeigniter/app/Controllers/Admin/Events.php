<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventModel;
use App\Models\EventCategoryModel;

class Events extends BaseController
{
    protected $eventModel;
    protected $categoryModel;

    public function __construct()
    {
        $this->eventModel = new EventModel();
        $this->categoryModel = new EventCategoryModel();

        helper(['url', 'text', 'form']);
    }

    // ==========================================
    // MENAMPILKAN SELURUH ACARA
    // ==========================================

    public function index()
    {
        $events = $this->eventModel
            ->select('events.*, event_categories.name AS category_name')
            ->join(
                'event_categories',
                'event_categories.id = events.category_id'
            )
            ->orderBy('events.created_at', 'DESC')
            ->findAll();

        return view('admin/events/index', [
            'title' => 'Manajemen Acara',
            'events' => $events,
        ]);
    }

    // ==========================================
    // MENAMBAHKAN ACARA
    // ==========================================

    public function create()
    {
        return $this->saveEvent();
    }

    // ==========================================
    // MENGEDIT ACARA
    // ==========================================

    public function edit($id)
    {
        $event = $this->eventModel->find((int) $id);

        if (!$event) {
            return redirect()->to('/admin/events')
                ->with('error', 'Acara tidak ditemukan.');
        }

        return $this->saveEvent((int) $id, $event);
    }

    // ==========================================
    // PROSES SIMPAN ACARA
    // ==========================================

    private function saveEvent(?int $id = null, ?array $event = null)
    {
        $data = [
            'title' => $id ? 'Edit Acara' : 'Tambah Acara',
            'event' => $event,
            'categories' => $this->categoryModel
                ->orderBy('name', 'ASC')
                ->findAll(),
            'validation' => null,
        ];

        if (strtolower($this->request->getMethod()) !== 'post') {
            return view('admin/events/form', $data);
        }

        $rules = [
            'category_id' => [
                'rules' => 'required|is_not_unique[event_categories.id]',
                'errors' => [
                    'required' => 'Kategori wajib dipilih.',
                    'is_not_unique' => 'Kategori tidak ditemukan.',
                ],
            ],

            'title' => [
                'rules' => 'required|min_length[3]|max_length[180]',
                'errors' => [
                    'required' => 'Judul acara wajib diisi.',
                ],
            ],

            'description' => 'required',
            'venue' => 'required|max_length[180]',
            'address' => 'permit_empty',
            'start_at' => 'required',
            'end_at' => 'required',
            'status' => 'required|in_list[draft,published,cancelled]',
        ];

        if (!$this->validate($rules)) {
            $data['validation'] = $this->validator;
            return view('admin/events/form', $data);
        }

        // ======================================
        // VALIDASI TANGGAL
        // ======================================

        $startInput = $this->request->getPost('start_at');
        $endInput = $this->request->getPost('end_at');

        $startDate = \DateTime::createFromFormat('!Y-m-d\TH:i', $startInput);
        $startErrors = \DateTime::getLastErrors();

        $endDate = \DateTime::createFromFormat('!Y-m-d\TH:i', $endInput);
        $endErrors = \DateTime::getLastErrors();

        $invalidStart = !$startDate || (
            $startErrors !== false &&
            ($startErrors['warning_count'] > 0 || $startErrors['error_count'] > 0)
        );

        $invalidEnd = !$endDate || (
            $endErrors !== false &&
            ($endErrors['warning_count'] > 0 || $endErrors['error_count'] > 0)
        );

        if ($invalidStart || $invalidEnd || $endDate <= $startDate) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Tanggal acara tidak valid. Waktu selesai harus setelah waktu mulai.');
        }

        // ======================================
        // UPLOAD BANNER
        // ======================================

        $bannerName = $event['banner'] ?? null;
        $banner = $this->request->getFile('banner');

        if ($banner && $banner->getError() !== UPLOAD_ERR_NO_FILE) {

            $allowedMimes = [
                'image/jpeg',
                'image/png',
                'image/webp',
            ];

            if (
                !$banner->isValid() ||
                !in_array($banner->getMimeType(), $allowedMimes, true) ||
                $banner->getSize() > 2 * 1024 * 1024
            ) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Banner harus JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.');
            }

            $uploadPath = FCPATH . 'uploads/events';

            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0775, true);
            }

            $newBanner = $banner->getRandomName();
            $banner->move($uploadPath, $newBanner);

            if ($bannerName && is_file($uploadPath . '/' . $bannerName)) {
                unlink($uploadPath . '/' . $bannerName);
            }

            $bannerName = $newBanner;
        }

        // ======================================
        // GENERATE UNIQUE SLUG
        // ======================================

        $baseSlug = url_title(
            $this->request->getPost('title'),
            '-',
            true
        );

        $slug = $baseSlug;
        $counter = 2;

        while (true) {
            $builder = $this->eventModel->where('slug', $slug);

            if ($id) {
                $builder->where('id !=', $id);
            }

            if (!$builder->first()) {
                break;
            }

            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        // ======================================
        // SIMPAN DATA
        // ======================================

        $eventData = [
            'category_id' => $this->request->getPost('category_id'),
            'title' => trim($this->request->getPost('title')),
            'slug' => $slug,
            'description' => $this->request->getPost('description'),
            'venue' => trim($this->request->getPost('venue')),
            'address' => trim((string) $this->request->getPost('address')),
            'start_at' => $startDate->format('Y-m-d H:i:s'),
            'end_at' => $endDate->format('Y-m-d H:i:s'),
            'banner' => $bannerName,
            'status' => $this->request->getPost('status'),
        ];

        if ($id) {
            $this->eventModel->update($id, $eventData);

            return redirect()->to('/admin/events')
                ->with('success', 'Acara berhasil diperbarui.');
        }

        $eventData['created_by'] = session()->get('user_id');

        $this->eventModel->insert($eventData);

        return redirect()->to('/admin/events')
            ->with('success', 'Acara baru berhasil ditambahkan.');
    }

    // ==========================================
    // MENGHAPUS ACARA
    // ==========================================

    public function delete($id)
    {
        $id = (int) $id;
        $event = $this->eventModel->find($id);

        if (!$event) {
            return redirect()->to('/admin/events')
                ->with('error', 'Acara tidak ditemukan.');
        }

        // Jangan menghapus acara yang sudah memiliki pesanan.
        $db = \Config\Database::connect();

        $hasOrders = $db->table('ticket_types')
            ->join(
                'order_items',
                'order_items.ticket_type_id = ticket_types.id'
            )
            ->where('ticket_types.event_id', $id)
            ->countAllResults();

        if ($hasOrders > 0) {
            return redirect()->to('/admin/events')
                ->with('error', 'Acara memiliki riwayat pesanan dan tidak dapat dihapus.');
        }

        $this->eventModel->delete($id);

        if ($event['banner']) {
            $path = FCPATH . 'uploads/events/' . $event['banner'];

            if (is_file($path)) {
                unlink($path);
            }
        }

        return redirect()->to('/admin/events')
            ->with('success', 'Acara berhasil dihapus.');
    }
}