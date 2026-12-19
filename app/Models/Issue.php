<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasAttachments;
use App\Traits\TracksUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Issue extends Model
{
    use Auditable, HasAttachments, HasFactory, SoftDeletes, TracksUser;

    public const ACTIVE_STATUSES = ['open', 'in_progress', 'pending'];

    protected $fillable = [
        'code', 'source', 'reporter_department', 'reporter_contact', 'tracking_pin', 'reported_at', 'location_id', 'device_id', 'category', 'reporter', 'title', 'problem', 'cause',
        'troubleshooting', 'solution', 'priority', 'status', 'handled_by', 'resolved_at',
    ];

    protected $casts = ['reported_at' => 'date', 'resolved_at' => 'datetime'];

    /** PIN pelacakan tiket tidak ikut ke array/JSON/audit. */
    protected $hidden = ['tracking_pin'];

    protected static function booted(): void
    {
        static::creating(function (Issue $issue) {
            $issue->code ??= static::nextCode();
        });
        static::saving(function (Issue $issue) {
            if (in_array($issue->status, ['resolved', 'closed']) && ! $issue->resolved_at) {
                $issue->resolved_at = now();
            } elseif (in_array($issue->status, self::ACTIVE_STATUSES)) {
                $issue->resolved_at = null;
            }
        });
    }

    public static function nextCode(): string
    {
        $prefix = 'ISS-'.now()->format('ym').'-';
        $last = static::withTrashed()->where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Simpan dengan retry bila kode bentrok (dua laporan disimpan bersamaan).
     */
    public static function createWithCode(array $attributes): self
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return static::create($attributes);
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
                unset($attributes['code']); // biarkan kode dibuat ulang
                usleep(random_int(20000, 120000));
            }
        }
    }

    public function isTicket(): bool
    {
        return $this->source === 'tiket';
    }

    public function scopeNewTickets($q)
    {
        return $q->where('source', 'tiket')->where('status', 'open');
    }

    public function location()
    {
        return $this->belongsTo(Location::class)->withTrashed();
    }

    public function device()
    {
        return $this->belongsTo(Device::class)->withTrashed();
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by')->withTrashed();
    }

    public function updates()
    {
        return $this->hasMany(IssueUpdate::class)->latest();
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function statusLabel(): string
    {
        return config('smileit.issue_statuses.'.$this->status, $this->status);
    }

    public function priorityLabel(): string
    {
        return config('smileit.issue_priorities.'.$this->priority, $this->priority);
    }

    public function categoryLabel(): string
    {
        return config('smileit.issue_categories.'.$this->category, $this->category);
    }

    public function auditLabel(): string
    {
        return $this->code.' - '.$this->title;
    }

    public function scopeActive($q)
    {
        return $q->whereIn('status', self::ACTIVE_STATUSES);
    }

    public function scopeSearch($q, ?string $term)
    {
        if (! $term) {
            return $q;
        }

        return $q->where(function ($q) use ($term) {
            $like = '%'.$term.'%';
            $q->where('code', 'like', $like)->orWhere('title', 'like', $like)->orWhere('problem', 'like', $like)
                ->orWhere('cause', 'like', $like)->orWhere('troubleshooting', 'like', $like)
                ->orWhere('solution', 'like', $like)->orWhere('reporter', 'like', $like);
        });
    }
}
