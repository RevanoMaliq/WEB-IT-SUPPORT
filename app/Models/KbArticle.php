<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasAttachments;
use App\Traits\TracksUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class KbArticle extends Model
{
    use Auditable, HasAttachments, HasFactory, SoftDeletes, TracksUser;

    protected $fillable = ['category_id', 'title', 'slug', 'summary', 'body', 'tags', 'status', 'version', 'is_pinned'];

    protected $casts = ['is_pinned' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(function (KbArticle $a) {
            $a->slug = static::uniqueSlug($a->title);
        });
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'artikel';
        $slug = $base;
        $i = 2;
        while (static::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category()
    {
        return $this->belongsTo(KbCategory::class, 'category_id')->withTrashed();
    }

    public function versions()
    {
        return $this->hasMany(KbArticleVersion::class)->orderByDesc('version');
    }

    public function tagList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->tags))));
    }

    public function attachmentsVisibleTo(User $user): bool
    {
        return $this->status === 'published' || $user->canManage();
    }

    public function scopeVisibleTo($q, User $user)
    {
        return $user->canManage() ? $q : $q->where('status', 'published');
    }

    public function scopeSearch($q, ?string $term)
    {
        if (! $term) {
            return $q;
        }

        return $q->where(function ($q) use ($term) {
            $like = '%'.$term.'%';
            $q->where('title', 'like', $like)->orWhere('summary', 'like', $like)->orWhere('tags', 'like', $like)->orWhere('body', 'like', $like);
        });
    }
}
