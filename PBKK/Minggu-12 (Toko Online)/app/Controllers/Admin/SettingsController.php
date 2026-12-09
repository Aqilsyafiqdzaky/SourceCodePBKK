<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\StoreSettingModel;

class SettingsController extends BaseController
{
    public function index()
    {
        $settings = model(StoreSettingModel::class)->allSettings();
        return $this->render('admin/settings/index', [
            'title' => 'Pengaturan Toko',
            'settings' => $settings,
            'checkoutReady' => model(StoreSettingModel::class)->checkoutReady(),
        ]);
    }

    public function save()
    {
        $rules = [
            'shipping_fee' => 'required|integer|greater_than_equal_to[0]',
            'free_shipping_threshold' => 'permit_empty|integer|greater_than_equal_to[0]',
            'payment_accounts' => 'permit_empty|max_length[5000]',
            'payment_instructions' => 'permit_empty|max_length[2000]',
            'store_email' => 'permit_empty|valid_email|max_length[190]',
            'store_whatsapp' => 'permit_empty|max_length[40]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $accountsText = trim((string) $this->request->getPost('payment_accounts'));
        $lineNumber = 0;
        foreach (preg_split('/\R/', $accountsText) ?: [] as $line) {
            $lineNumber++;
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) !== 3 || in_array('', $parts, true)) {
                return redirect()->back()->withInput()->with('errors', [
                    'payment_accounts' => 'Baris ' . $lineNumber . ' harus berformat: Bank | Nomor rekening | Nama pemilik.',
                ]);
            }
        }

        $saved = model(StoreSettingModel::class)->saveSettings([
            'shipping_fee' => (string) $this->request->getPost('shipping_fee'),
            'free_shipping_threshold' => (string) ($this->request->getPost('free_shipping_threshold') ?: '0'),
            'payment_accounts' => $accountsText,
            'payment_instructions' => trim((string) $this->request->getPost('payment_instructions')),
            'store_email' => strtolower(trim((string) $this->request->getPost('store_email'))),
            'store_whatsapp' => trim((string) $this->request->getPost('store_whatsapp')),
        ]);

        if (! $saved) {
            return redirect()->back()->withInput()->with('error', 'Pengaturan toko gagal disimpan. Silakan coba kembali.');
        }

        $message = model(StoreSettingModel::class)->checkoutReady()
            ? 'Pengaturan toko berhasil disimpan. Checkout sudah dapat digunakan.'
            : 'Pengaturan tersimpan. Checkout masih ditutup sampai rekening pembayaran ditambahkan.';

        return redirect()->to(site_url('admin/pengaturan'))->with('success', $message);
    }
}
