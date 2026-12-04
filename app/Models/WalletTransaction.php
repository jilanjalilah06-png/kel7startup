<?php

// WalletTransaction.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    protected $fillable = ['wallet_id', 'order_id', 'tipe', 'nominal', 'keterangan'];

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }
}
