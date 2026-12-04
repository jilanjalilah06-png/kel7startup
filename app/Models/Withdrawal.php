<?php

// Withdrawal.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Withdrawal extends Model
{
    protected $fillable = ['user_id', 'nominal', 'bank', 'no_rekening', 'atas_nama', 'status'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
