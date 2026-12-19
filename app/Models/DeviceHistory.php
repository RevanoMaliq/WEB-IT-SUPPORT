<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class DeviceHistory extends Model
{
    use Auditable;

    protected $fillable = ['device_id', 'date', 'type', 'description', 'user_id'];

    protected $casts = ['date' => 'date'];

    public function device()
    {
        return $this->belongsTo(Device::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function typeLabel(): string
    {
        return config('smileit.device_history_types.'.$this->type, $this->type);
    }

    public function auditLabel(): string
    {
        return 'Riwayat: '.str($this->description)->limit(60);
    }
}
