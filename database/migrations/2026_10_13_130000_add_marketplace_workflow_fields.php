<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seller_profiles', function (Blueprint $table) {
            $table->string('telepon', 30)->nullable();
            $table->string('kota', 100)->nullable();
            $table->string('provinsi', 100)->nullable();
            $table->string('kode_pos', 10)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('nama_penerima', 120)->nullable();
            $table->string('telepon_penerima', 30)->nullable();
            $table->decimal('latitude_kirim', 10, 7)->nullable();
            $table->decimal('longitude_kirim', 10, 7)->nullable();
            $table->string('kurir', 20)->nullable();
            $table->string('layanan_kurir', 80)->nullable();
            $table->string('url_lacak', 500)->nullable();
            $table->string('status_pengiriman', 30)->default('belum_dikirim');
        });

        Schema::create('price_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('harga_tawar', 15, 2);
            $table->unsignedInteger('qty')->default(1);
            $table->text('pesan')->nullable();
            $table->string('status', 20)->default('menunggu'); // menunggu, diterima, ditolak, dibatalkan, kedaluwarsa
            $table->timestamp('berlaku_sampai')->nullable();
            $table->timestamp('dijawab_pada')->nullable();
            $table->timestamps();
            $table->index(['seller_id', 'status']);
            $table->index(['buyer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_offers');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['nama_penerima', 'telepon_penerima', 'latitude_kirim', 'longitude_kirim', 'kurir', 'layanan_kurir', 'url_lacak', 'status_pengiriman']);
        });
        Schema::table('seller_profiles', function (Blueprint $table) {
            $table->dropColumn(['telepon', 'kota', 'provinsi', 'kode_pos', 'latitude', 'longitude']);
        });
    }
};
