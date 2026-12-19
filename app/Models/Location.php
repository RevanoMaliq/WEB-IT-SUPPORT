<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Location extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['code', 'name', 'type', 'parent_id', 'address', 'pic', 'phone', 'notes', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function parent()
    {
        return $this->belongsTo(Location::class, 'parent_id');
    }

    public function devices()
    {
        return $this->hasMany(Device::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    public function typeLabel(): string
    {
        return config('smileit.location_types.'.$this->type, $this->type);
    }

    /** Daftar lokasi untuk dropdown. */
    public static function options()
    {
        // Lokasi nonaktif tetap muncul (diberi tanda) agar data lama tidak kehilangan lokasinya saat diedit
        return static::orderByDesc('is_active')->orderBy('type')->orderBy('name')->get()
            ->mapWithKeys(fn ($l) => [$l->id => $l->name.($l->is_active ? '' : ' (nonaktif)')]);
    }
}
