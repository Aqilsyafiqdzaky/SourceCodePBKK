<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintEvidence extends Model
{
    protected $table = 'complaint_evidences';

    protected $fillable = [
        'complaint_id',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'file_content',
    ];

    protected $hidden = ['file_content'];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }
}
