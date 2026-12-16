<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintStatusHistory extends Model
{
    protected $fillable = [
        'complaint_id',
        'from_status_id',
        'to_status_id',
        'changed_by',
        'note',
        'evidence_path',
        'evidence_original_name',
        'evidence_mime_type',
        'evidence_size',
        'evidence_content',
    ];

    protected $hidden = ['evidence_content'];

    public function complaint(): BelongsTo { return $this->belongsTo(Complaint::class); }
    public function fromStatus(): BelongsTo { return $this->belongsTo(Status::class, 'from_status_id'); }
    public function toStatus(): BelongsTo { return $this->belongsTo(Status::class, 'to_status_id'); }
    public function changer(): BelongsTo { return $this->belongsTo(User::class, 'changed_by'); }

    public function hasEvidence(): bool
    {
        return filled($this->evidence_path) || filled($this->evidence_content);
    }

    public function isEvidenceImage(): bool
    {
        return str_starts_with((string) $this->evidence_mime_type, 'image/');
    }
}
