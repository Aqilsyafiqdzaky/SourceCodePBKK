<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    protected $fillable = ['complaint_number', 'user_id', 'category_id', 'status_id', 'title', 'description', 'submitted_at'];
    protected function casts(): array { return ['submitted_at' => 'datetime']; }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function status(): BelongsTo { return $this->belongsTo(Status::class); }
    public function evidences(): HasMany{ return $this->hasMany(ComplaintEvidence::class,'complaint_id','id'); }
    public function statusHistories(): HasMany { return $this->hasMany(ComplaintStatusHistory::class)->latest(); }
    public function responses(): HasMany { return $this->hasMany(ComplaintResponse::class)->latest(); }
}
