<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasAttachments;
use App\Traits\TracksUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Device extends Model
{
    use Auditable, HasAttachments, HasFactory, SoftDeletes, TracksUser;

    protected $fillable = [
        'asset_code', 'name', 'category_id', 'location_id', 'room', 'brand', 'model', 'serial_number', 'specifications',
        'ip_address', 'mac_address', 'assigned_to', 'department', 'condition', 'status', 'purchase_date', 'purchase_price',
        'vendor', 'warranty_until', 'photo_path', 'notes',
    ];

    protected $casts = ['purchase_date' => 'date', 'warranty_until' => 'date', 'purchase_price' => 'decimal:2'];

    protected static function booted(): void
    {
        static::creating(function (Device $device) {
            $device->qr_token ??= static::newQrToken();
        });
    }

    /** Token acak 10 karakter (huruf kecil & angka tanpa yang mirip: 0/o, 1/l/i). */
    public static function newQrToken(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        do {
            $token = '';
            for ($i = 0; $i < 10; $i++) {
                $token .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::withTrashed()->where('qr_token', $token)->exists());

        return $token;
    }

    /** Alamat yang dibuka saat QR label perangkat di-scan. Memakai QR_BASE_URL / APP_URL (bukan alamat browser admin). */
    public function reportUrl(): string
    {
        $base = config('smileit.qr_base_url') ?: config('app.url');

        return rtrim($base, '/').'/lapor/p/'.$this->qr_token;
    }

    public function category()
    {
        return $this->belongsTo(DeviceCategory::class, 'category_id')->withTrashed();
    }

    public function location()
    {
        return $this->belongsTo(Location::class)->withTrashed();
    }

    public function histories()
    {
        return $this->hasMany(DeviceHistory::class)->orderByDesc('date')->orderByDesc('id');
    }

    public function issues()
    {
        return $this->hasMany(Issue::class)->latest('reported_at');
    }

    public function maintenances()
    {
        return $this->hasMany(Maintenance::class)->latest('scheduled_date');
    }

    public function ipAddresses()
    {
        return $this->hasMany(IpAddress::class);
    }

    public function conditionLabel(): string
    {
        return config('smileit.device_conditions.'.$this->condition, $this->condition);
    }

    public function statusLabel(): string
    {
        return config('smileit.device_statuses.'.$this->status, $this->status);
    }

    public function auditLabel(): string
    {
        return $this->asset_code.' - '.$this->name;
    }

    public static function options()
    {
        return static::orderBy('asset_code')->get(['id', 'asset_code', 'name', 'location_id'])
            ->mapWithKeys(fn ($d) => [$d->id => $d->asset_code.' — '.$d->name]);
    }

    public function scopeSearch($q, ?string $term)
    {
        if (! $term) {
            return $q;
        }

        return $q->where(function ($q) use ($term) {
            $like = '%'.$term.'%';
            $q->where('asset_code', 'like', $like)->orWhere('name', 'like', $like)->orWhere('brand', 'like', $like)
                ->orWhere('model', 'like', $like)->orWhere('serial_number', 'like', $like)->orWhere('ip_address', 'like', $like)
                ->orWhere('mac_address', 'like', $like)->orWhere('assigned_to', 'like', $like)->orWhere('specifications', 'like', $like);
        });
    }
}
