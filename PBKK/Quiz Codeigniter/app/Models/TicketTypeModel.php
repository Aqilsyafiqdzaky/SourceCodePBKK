<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketTypeModel extends Model
{
    protected $table = 'ticket_types';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'event_id',
        'name',
        'description',
        'price',
        'quota',
        'sold',
        'reserved',
        'sales_start_at',
        'sales_end_at',
        'status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}