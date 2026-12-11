<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A customer review added by hand in Admin (for example copied from Google). Only published ones are shown on the Customer Reviews page. */
class CustomerReview extends Model
{
    protected $fillable = ['name', 'rating', 'body', 'reviewed_on', 'photo', 'source', 'is_published', 'sort_order'];

    protected $casts = [
        'rating' => 'integer',
        'reviewed_on' => 'date',
        'is_published' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** Display order: the order set in Admin, then newest review first. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('reviewed_on')->orderByDesc('id');
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo) {
            return null;
        }

        return Str::startsWith($this->photo, ['http://', 'https://']) ? $this->photo : asset('storage/'.$this->photo);
    }

    /** "R", "AK" … for the round badge shown when there is no photo. */
    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];

        return Str::upper(Str::substr($parts[0] ?? '', 0, 1).(count($parts) > 1 ? Str::substr(end($parts), 0, 1) : ''));
    }
}