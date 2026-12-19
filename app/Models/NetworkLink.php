<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class NetworkLink extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'type', 'from_location_id', 'to_location_id', 'router_device_id', 'provider', 'protocol', 'endpoint',
        'local_subnet', 'remote_subnet', 'tunnel_ip', 'bandwidth', 'circuit_id', 'status', 'notes',
    ];

    public function fromLocation()
    {
        return $this->belongsTo(Location::class, 'from_location_id')->withTrashed();
    }

    public function toLocation()
    {
        return $this->belongsTo(Location::class, 'to_location_id')->withTrashed();
    }

    public function router()
    {
        return $this->belongsTo(Device::class, 'router_device_id')->withTrashed();
    }

    public function typeLabel(): string
    {
        return config('smileit.link_types.'.$this->type, $this->type);
    }

    public function statusLabel(): string
    {
        return config('smileit.link_statuses.'.$this->status, $this->status);
    }
}
