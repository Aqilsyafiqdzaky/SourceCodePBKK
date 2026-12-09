<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderModel extends Model
{
    protected $table            = 'orders';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'user_id', 'address_id', 'order_number', 'recipient_name', 'phone', 'address', 'city', 'province', 'postal_code', 'note',
        'subtotal', 'shipping_cost', 'grand_total', 'status', 'payment_status', 'payment_proof',
        'payment_note', 'verified_by', 'verified_at', 'tracking_number', 'shipped_at', 'completed_at',
    ];
}
