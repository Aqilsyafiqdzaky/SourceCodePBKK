<?php

namespace App\Models;

use CodeIgniter\Model;

class AddressModel extends Model
{
    protected $table            = 'addresses';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'user_id', 'label', 'recipient_name', 'phone', 'address', 'city', 'province', 'postal_code', 'is_default',
    ];

    public function forUser(int $userId): array
    {
        return $this->where('user_id', $userId)
            ->orderBy('is_default', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    public function findOwned(int $id, int $userId): ?array
    {
        $row = $this->where('id', $id)->where('user_id', $userId)->first();
        return is_array($row) ? $row : null;
    }

    public function createForUser(int $userId, array $data): int|false
    {
        $this->db->transBegin();
        $existingCount = $this->where('user_id', $userId)->countAllResults();
        $data['user_id'] = $userId;
        $data['is_default'] = $existingCount === 0 || ! empty($data['is_default']) ? 1 : 0;

        if ($data['is_default']) {
            $this->db->table($this->table)->where('user_id', $userId)->update(['is_default' => 0]);
        }

        $id = $this->insert($data, true);
        if (! $id || $this->db->transStatus() === false) {
            $this->db->transRollback();
            return false;
        }

        $this->db->transCommit();
        return (int) $id;
    }

    public function updateOwned(int $id, int $userId, array $data, bool $makeDefault): bool
    {
        $this->db->transBegin();
        $owned = $this->db->query(
            'SELECT id FROM addresses WHERE id = ? AND user_id = ? FOR UPDATE',
            [$id, $userId]
        )->getRowArray();

        if (! $owned) {
            $this->db->transRollback();
            return false;
        }

        if (! $this->update($id, $data)) {
            $this->db->transRollback();
            return false;
        }

        if ($makeDefault) {
            $this->db->table($this->table)->where('user_id', $userId)->update(['is_default' => 0]);
            $this->db->table($this->table)->where('id', $id)->where('user_id', $userId)->update(['is_default' => 1]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return false;
        }

        $this->db->transCommit();
        return true;
    }

    public function makeDefault(int $id, int $userId): bool
    {
        $this->db->transBegin();
        $owned = $this->db->query(
            'SELECT id FROM addresses WHERE id = ? AND user_id = ? FOR UPDATE',
            [$id, $userId]
        )->getRowArray();

        if (! $owned) {
            $this->db->transRollback();
            return false;
        }

        $this->db->table($this->table)->where('user_id', $userId)->update(['is_default' => 0]);
        $this->db->table($this->table)->where('id', $id)->where('user_id', $userId)->update(['is_default' => 1]);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return false;
        }

        $this->db->transCommit();
        return true;
    }

    public function deleteOwned(int $id, int $userId): bool
    {
        $this->db->transBegin();
        $address = $this->db->query(
            'SELECT * FROM addresses WHERE id = ? AND user_id = ? FOR UPDATE',
            [$id, $userId]
        )->getRowArray();

        if (! $address) {
            $this->db->transRollback();
            return false;
        }

        if (! $this->delete($id)) {
            $this->db->transRollback();
            return false;
        }

        if ((int) $address['is_default'] === 1) {
            $replacement = $this->where('user_id', $userId)->orderBy('id', 'ASC')->first();
            if ($replacement) {
                $this->db->table($this->table)
                    ->where('id', (int) $replacement['id'])
                    ->where('user_id', $userId)
                    ->update(['is_default' => 1]);
            }
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return false;
        }

        $this->db->transCommit();
        return true;
    }
}
