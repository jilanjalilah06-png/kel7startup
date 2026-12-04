<?php

// StockMovement.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = ['product_id', 'tipe', 'qty', 'referensi', 'catatan'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
