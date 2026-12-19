<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasAttachments;
use App\Traits\TracksUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class NetworkDocument extends Model
{
    use Auditable, HasAttachments, HasFactory, SoftDeletes, TracksUser;

    /** Tipe dokumen yang dianggap sensitif (tidak tampil untuk Management). */
    public const SENSITIVE_TYPES = ['konfigurasi', 'backup'];

    protected $fillable = ['title', 'type', 'location_id', 'device_id', 'version', 'document_date', 'content'];

    protected $casts = ['document_date' => 'date'];

    public function location()
    {
        return $this->belongsTo(Location::class)->withTrashed();
    }

    public function device()
    {
        return $this->belongsTo(Device::class)->withTrashed();
    }

    public function typeLabel(): string
    {
        return config('smileit.network_doc_types.'.$this->type, $this->type);
    }

    public function isSensitive(): bool
    {
        return in_array($this->type, self::SENSITIVE_TYPES, true);
    }

    public function attachmentsVisibleTo(User $user): bool
    {
        return ! $this->isSensitive() || $user->canManage();
    }

    public function scopeVisibleTo($q, User $user)
    {
        return $user->canManage() ? $q : $q->whereNotIn('type', self::SENSITIVE_TYPES);
    }
}
