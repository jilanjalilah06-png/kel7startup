<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    protected $fillable = [
        'product_id',
        'buyer_id',
        'seller_id',
        'hidden_by_buyer_at',
        'hidden_by_seller_at',
        'blocked_by_buyer_at',
        'blocked_by_seller_at',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function isHiddenFor(User $user): bool
    {
        return $user->id === $this->buyer_id
            ? $this->hidden_by_buyer_at !== null
            : $this->hidden_by_seller_at !== null;
    }

    public function isBlocked(): bool
    {
        return $this->blocked_by_buyer_at !== null || $this->blocked_by_seller_at !== null;
    }

    public function isBlockedBy(User $user): bool
    {
        return $user->id === $this->buyer_id
            ? $this->blocked_by_buyer_at !== null
            : $this->blocked_by_seller_at !== null;
    }
}
