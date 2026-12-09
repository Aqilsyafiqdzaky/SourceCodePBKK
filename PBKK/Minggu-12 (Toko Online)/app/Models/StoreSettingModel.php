<?php

namespace App\Models;

use CodeIgniter\Model;

class StoreSettingModel extends Model
{
    protected $table         = 'store_settings';
    protected $primaryKey    = 'setting_key';
    protected $returnType    = 'array';
    protected $useAutoIncrement = false;
    protected $useTimestamps = false;
    protected $allowedFields = ['setting_key', 'setting_value', 'updated_at'];

    public const DEFAULTS = [
        'shipping_fee' => '15000',
        'free_shipping_threshold' => '300000',
        'payment_accounts' => '',
        'payment_instructions' => 'Silakan transfer sesuai total pesanan dan unggah bukti pembayaran pada halaman pesanan.',
        'store_email' => '',
        'store_whatsapp' => '',
    ];

    public function allSettings(): array
    {
        $rows = $this->findAll();
        $values = [];
        foreach ($rows as $row) {
            $values[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
        return array_replace(self::DEFAULTS, $values);
    }

    public function setting(string $key): string
    {
        $all = $this->allSettings();
        return (string) ($all[$key] ?? '');
    }

    public function saveSettings(array $values): bool
    {
        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        foreach (array_intersect_key($values, self::DEFAULTS) as $key => $value) {
            $existing = $this->where('setting_key', $key)->first();
            $data = ['setting_value' => (string) $value, 'updated_at' => $now];
            $saved = $existing
                ? $this->update($key, $data)
                : $this->insert(['setting_key' => $key] + $data);

            if ($saved === false) {
                $this->db->transRollback();
                return false;
            }
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return false;
        }

        $this->db->transCommit();
        return true;
    }

    /** Format tiap baris: Bank | Nomor rekening | Nama pemilik. */
    public function paymentAccounts(): array
    {
        $accounts = [];
        foreach (preg_split('/\R/', $this->setting('payment_accounts')) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) === 3 && $parts[0] !== '' && $parts[1] !== '' && $parts[2] !== '') {
                $accounts[] = ['bank' => $parts[0], 'number' => $parts[1], 'holder' => $parts[2]];
            }
        }
        return $accounts;
    }

    public function checkoutReady(): bool
    {
        return $this->paymentAccounts() !== [];
    }

    public function shippingCost(int|float $subtotal): int
    {
        $threshold = (int) $this->setting('free_shipping_threshold');
        if ($threshold > 0 && $subtotal >= $threshold) {
            return 0;
        }
        return (int) $this->setting('shipping_fee');
    }
}
