<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The Roman Urdu (locale "ur") version of a blog article. See Post::localizedTo(). */
class PostTranslation extends Model
{
    public const UR = 'ur';

    protected $fillable = ['post_id', 'locale', 'title', 'excerpt', 'body', 'category', 'meta_title', 'meta_description', 'image_alt', 'is_published'];

    protected $casts = ['is_published' => 'boolean'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}