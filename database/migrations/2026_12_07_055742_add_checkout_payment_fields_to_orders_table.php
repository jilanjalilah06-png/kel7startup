<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('user_address_id')
                ->nullable()
                ->after('buyer_id')
                ->constrained('user_addresses')
                ->nullOnDelete();
            $table->decimal('subtotal', 15, 2)->default(0)->after('total');
            $table->decimal('diskon', 15, 2)->default(0)->after('subtotal');
            $table->foreignId('voucher_id')->nullable()->after('diskon')->constrained('vouchers')->nullOnDelete();
            $table->string('voucher_code', 40)->nullable()->after('voucher_id');
            $table->string('shipping_provider', 30)->nullable()->after('layanan_kurir');
            $table->string('payment_gateway', 30)->nullable()->after('shipping_provider');
            $table->string('payment_reference', 100)->nullable()->after('payment_gateway');
            $table->string('midtrans_snap_token')->nullable()->after('payment_reference');
            $table->string('midtrans_redirect_url', 500)->nullable()->after('midtrans_snap_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['user_address_id']);
            $table->dropForeign(['voucher_id']);
            $table->dropColumn([
                'user_address_id',
                'subtotal',
                'diskon',
                'voucher_id',
                'voucher_code',
                'shipping_provider',
                'payment_gateway',
                'payment_reference',
                'midtrans_snap_token',
                'midtrans_redirect_url',
            ]);
        });
    }
};
