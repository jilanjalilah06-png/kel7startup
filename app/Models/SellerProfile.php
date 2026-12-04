<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SellerProfile extends Model
{
    protected $fillable = [
        'user_id',
        'nama_toko',
        'alamat',
        'bank',
        'no_rekening',
        'atas_nama',
        'kategori_barang',
        'payout_method',
        'is_verified',
        'telepon',
        'kota',
        'provinsi',
        'kode_pos',
        'latitude',
        'longitude',
        'identity_verification_status',
        'identity_document_path',
        'face_photo_path',
        'verification_note',
        'verification_submitted_at',
        'verification_reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'verification_submitted_at' => 'datetime',
            'verification_reviewed_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isProfileComplete(): bool
    {
        return filled($this->nama_toko)
            && filled($this->telepon)
            && filled($this->alamat)
            && filled($this->kota);
    }

    public function isReadyToSell(): bool
    {
        return $this->isProfileComplete() || $this->is_verified;
    }
}
