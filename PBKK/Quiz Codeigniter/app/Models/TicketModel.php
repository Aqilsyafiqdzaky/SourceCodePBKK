<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketModel extends Model
{
    protected $table = 'tickets';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'order_item_id',
        'ticket_code',
        'qr_token',
        'status',
        'checked_in_at',
        'checked_in_by',
    ];

    protected $useTimestamps = false;
}