<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintStatusHistory extends Model
{
    protected $fillable = ['complaint_id', 'from_status_id', 'to_status_id', 'changed_by', 'note'];
    public function complaint(): BelongsTo { return $this->belongsTo(Complaint::class); }
    public function fromStatus(): BelongsTo { return $this->belongsTo(Status::class, 'from_status_id'); }
    public function toStatus(): BelongsTo { return $this->belongsTo(Status::class, 'to_status_id'); }
    public function changer(): BelongsTo { return $this->belongsTo(User::class, 'changed_by'); }
}
