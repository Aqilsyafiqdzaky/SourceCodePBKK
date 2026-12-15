<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_REPORTER = 'pelapor';

    protected $fillable = ['name', 'email', 'phone', 'role', 'password'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function isAdmin(): bool { return $this->role === self::ROLE_ADMIN; }
    public function isReporter(): bool { return $this->role === self::ROLE_REPORTER; }
    public function complaints() { return $this->hasMany(Complaint::class); }
    public function complaintResponses() { return $this->hasMany(ComplaintResponse::class); }
    public function statusChanges() { return $this->hasMany(ComplaintStatusHistory::class, 'changed_by'); }
}
