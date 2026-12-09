<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderStatusHistoryModel extends Model
{
    protected $table         = 'order_status_history';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['order_id', 'from_status', 'to_status', 'changed_by', 'note', 'created_at'];

    public function record(int $orderId, ?string $from, string $to, ?int $changedBy, ?string $note = null): bool
    {
        return (bool) $this->insert([
            'order_id' => $orderId,
            'from_status' => $from,
            'to_status' => $to,
            'changed_by' => $changedBy,
            'note' => $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 255) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function forOrder(int $orderId): array
    {
        return $this->select('order_status_history.*, users.name AS actor_name, users.role AS actor_role')
            ->join('users', 'users.id = order_status_history.changed_by', 'left')
            ->where('order_status_history.order_id', $orderId)
            ->orderBy('order_status_history.created_at', 'ASC')
            ->orderBy('order_status_history.id', 'ASC')
            ->findAll();
    }
}
