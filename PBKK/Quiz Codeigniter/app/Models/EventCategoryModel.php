<?php

namespace App\Models;

use CodeIgniter\Model;

class EventCategoryModel extends Model
{
    protected $table = 'event_categories';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'name',
        'slug',
        'description',
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}