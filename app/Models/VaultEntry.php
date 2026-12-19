<?php

namespace App\Models;

use App\Services\VaultCipher;
use App\Traits\Auditable;
use App\Traits\TracksUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VaultEntry extends Model
{
    use Auditable, HasFactory, SoftDeletes, TracksUser;

    protected $fillable = ['name', 'category', 'location_id', 'username', 'access_url', 'pic', 'notes', 'access_level', 'password_changed_at'];

    /** Kolom terenkripsi tidak pernah ikut ke array/JSON. */
    protected $hidden = ['secret', 'secret_notes'];

    protected $casts = ['password_changed_at' => 'datetime'];

    public function location()
    {
        return $this->belongsTo(Location::class)->withTrashed();
    }

    public function accessLogs()
    {
        return $this->hasMany(VaultAccessLog::class)->latest('created_at');
    }

    public function setSecret(string $plain): void
    {
        $this->attributes['secret'] = app(VaultCipher::class)->encrypt($plain);
        $this->password_changed_at = now();
    }

    public function setSecretNotes(?string $plain): void
    {
        $this->attributes['secret_notes'] = $plain === null || $plain === '' ? null : app(VaultCipher::class)->encrypt($plain);
    }

    public function revealSecret(): string
    {
        return app(VaultCipher::class)->decrypt($this->attributes['secret']);
    }

    public function revealSecretNotes(): ?string
    {
        return $this->attributes['secret_notes'] ? app(VaultCipher::class)->decrypt($this->attributes['secret_notes']) : null;
    }

    public function categoryLabel(): string
    {
        return config('smileit.vault_categories.'.$this->category, $this->category);
    }

    public function accessibleBy(User $user): bool
    {
        return $user->isAdmin() || ($user->isStaff() && $this->access_level === 'staff');
    }

    public function scopeVisibleTo($q, User $user)
    {
        if ($user->isAdmin()) {
            return $q;
        }
        if ($user->isStaff()) {
            return $q->where('access_level', 'staff');
        }

        return $q->whereRaw('1 = 0');
    }
}
