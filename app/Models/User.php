<?php

namespace App\Models;

use App\Traits\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable, SoftDeletes;

    public const ADMIN = 'admin';
    public const STAFF = 'staff';
    public const MANAGEMENT = 'management';

    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone', 'position', 'is_active', 'must_change_password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ADMIN;
    }

    public function isStaff(): bool
    {
        return $this->role === self::STAFF;
    }

    public function isManagement(): bool
    {
        return $this->role === self::MANAGEMENT;
    }

    /** Admin & Staff IT boleh mengubah data operasional. */
    public function canManage(): bool
    {
        return in_array($this->role, [self::ADMIN, self::STAFF], true);
    }

    public function roleLabel(): string
    {
        return config('smileit.roles.'.$this->role, $this->role);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));

        return strtoupper(mb_substr($parts[0] ?? '', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }
}
