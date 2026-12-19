<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasAttachments;
use App\Traits\TracksUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Maintenance extends Model
{
    use Auditable, HasAttachments, HasFactory, SoftDeletes, TracksUser;

    protected $fillable = [
        'title', 'type', 'location_id', 'device_id', 'scheduled_date', 'performed_date', 'status', 'checklist', 'actions',
        'condition_after', 'cost', 'next_schedule_date', 'technician_id', 'notes',
    ];

    protected $casts = [
        'scheduled_date' => 'date', 'performed_date' => 'date', 'next_schedule_date' => 'date',
        'checklist' => 'array', 'cost' => 'decimal:2',
    ];

    public function location()
    {
        return $this->belongsTo(Location::class)->withTrashed();
    }

    public function device()
    {
        return $this->belongsTo(Device::class)->withTrashed();
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'technician_id')->withTrashed();
    }

    public function statusLabel(): string
    {
        return config('smileit.maintenance_statuses.'.$this->status, $this->status);
    }

    public function typeLabel(): string
    {
        return config('smileit.maintenance_types.'.$this->type, $this->type);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'dijadwalkan' && $this->scheduled_date->lt(today());
    }

    public function checklistProgress(): string
    {
        $items = collect($this->checklist ?? []);

        return $items->where('done', true)->count().'/'.$items->count();
    }
}
