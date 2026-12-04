<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'seller_id', 'nama', 'deskripsi', 'harga',
        'stok', 'berat', 'kategori', 'foto', 'is_active',
        'approval_status', 'approval_note', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function priceOffers()
    {
        return $this->hasMany(PriceOffer::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }
}
