<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Status extends Model
{
    protected $fillable = ['code', 'name', 'color', 'position'];
    public function complaints(): HasMany { return $this->hasMany(Complaint::class); }
    public function incomingHistory(): HasMany { return $this->hasMany(ComplaintStatusHistory::class, 'to_status_id'); }
}
