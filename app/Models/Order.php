<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    // ==== KONSTANTA STATUS ====
    // Supaya tidak salah tulis string di banyak tempat.
    // Alur: unpaid → paid → shipped → completed
    const STATUS_UNPAID = 'unpaid';

    const STATUS_PAID = 'paid';

    const STATUS_SHIPPED = 'shipped';

    const STATUS_COMPLETED = 'completed';

    const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'kode_order', 'buyer_id', 'user_address_id', 'subtotal', 'diskon', 'voucher_id', 'voucher_code',
        'total', 'ongkir',
        'alamat_kirim', 'status', 'no_resi', 'paid_at', 'nama_penerima',
        'telepon_penerima', 'latitude_kirim', 'longitude_kirim', 'kurir',
        'layanan_kurir', 'url_lacak', 'status_pengiriman', 'shipping_provider',
        'payment_gateway', 'payment_reference', 'midtrans_snap_token', 'midtrans_redirect_url',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function shippingAddress(): BelongsTo
    {
        return $this->belongsTo(UserAddress::class, 'user_address_id');
    }

    public function sellerRating(): HasOne
    {
        return $this->hasOne(SellerRating::class);
    }

    // Accessor: dipanggil otomatis sebagai $order->status_label
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_UNPAID => 'Belum Bayar',
            self::STATUS_PAID => 'Dibayar',
            self::STATUS_SHIPPED => 'Dikirim',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => $this->status,
        };
    }

    // Accessor: warna badge Bootstrap, dipanggil $order->status_badge
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_UNPAID => 'warning',
            self::STATUS_PAID => 'info',
            self::STATUS_SHIPPED => 'primary',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_CANCELLED => 'danger',
            default => 'secondary',
        };
    }
}
