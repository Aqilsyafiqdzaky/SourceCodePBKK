<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table = 'events';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'category_id',
        'created_by',
        'title',
        'slug',
        'description',
        'venue',
        'address',
        'start_at',
        'end_at',
        'banner',
        'status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}