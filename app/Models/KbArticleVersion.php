<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KbArticleVersion extends Model
{
    protected $fillable = ['kb_article_id', 'version', 'title', 'summary', 'body', 'change_note', 'user_id'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function article()
    {
        return $this->belongsTo(KbArticle::class, 'kb_article_id')->withTrashed();
    }
}
