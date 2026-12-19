<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Activity extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['date', 'user_id', 'location_id', 'category', 'title', 'description', 'start_time', 'end_time', 'status', 'follow_up', 'issue_id', 'device_id'];

    protected $casts = ['date' => 'date'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function location()
    {
        return $this->belongsTo(Location::class)->withTrashed();
    }

    public function issue()
    {
        return $this->belongsTo(Issue::class)->withTrashed();
    }

    public function device()
    {
        return $this->belongsTo(Device::class)->withTrashed();
    }

    public function categoryLabel(): string
    {
        return config('smileit.activity_categories.'.$this->category, $this->category);
    }

    public function statusLabel(): string
    {
        return config('smileit.activity_statuses.'.$this->status, $this->status);
    }

    public function durationMinutes(): ?int
    {
        if (! $this->start_time || ! $this->end_time) {
            return null;
        }
        $start = strtotime($this->start_time);
        $end = strtotime($this->end_time);

        return $end >= $start ? (int) (($end - $start) / 60) : null;
    }

    public function durationLabel(): string
    {
        $m = $this->durationMinutes();
        if ($m === null) {
            return '-';
        }

        return ($m >= 60 ? intdiv($m, 60).' j ' : '').($m % 60).' m';
    }
}
