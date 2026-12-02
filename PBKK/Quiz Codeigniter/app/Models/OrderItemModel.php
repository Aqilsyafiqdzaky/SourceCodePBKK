<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderItemModel extends Model
{
    protected $table = 'order_items';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'order_id',
        'ticket_type_id',
        'event_title',
        'ticket_name',
        'quantity',
        'unit_price',
        'subtotal',
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}