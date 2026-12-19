<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IssueUpdate extends Model
{
    protected $fillable = ['issue_id', 'user_id', 'status_from', 'status_to', 'note', 'is_public', 'from_reporter'];

    protected $casts = ['is_public' => 'boolean', 'from_reporter' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
