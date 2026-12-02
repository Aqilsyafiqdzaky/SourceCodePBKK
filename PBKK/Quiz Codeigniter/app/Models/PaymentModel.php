<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table = 'payments';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'order_id',
        'payment_method',
        'amount',
        'proof_path',
        'status',
        'payment_reference',
        'notes',
        'verified_by',
        'verified_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}