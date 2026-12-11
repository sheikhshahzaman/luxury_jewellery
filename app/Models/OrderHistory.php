<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of an order's timeline: a status, payment or shipping change, or a note. */
class OrderHistory extends Model
{
    public $timestamps = false;

    protected $fillable = ['order_id', 'type', 'from_value', 'to_value', 'note', 'user_id', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** A short sentence for the timeline. */
    public function getSummaryAttribute(): string
    {
        return match ($this->type) {
            'status' => $this->from_value
                ? 'Status changed from '.ucfirst($this->from_value).' to '.ucfirst((string) $this->to_value)
                : 'Order '.($this->to_value === 'pending' ? 'placed' : 'created as '.ucfirst((string) $this->to_value)),
            'payment' => 'Payment: '.($this->to_value ?: 'updated'),
            'shipping' => 'Shipping: '.($this->to_value ?: 'updated'),
            default => 'Note added',
        };
    }
}