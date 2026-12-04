<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('kode_order')->unique();      // RLP-XXXXXXXX
            $table->foreignId('buyer_id')->constrained('users');
            $table->decimal('total', 15, 2);             // subtotal + ongkir
            $table->decimal('ongkir', 15, 2)->default(0);
            $table->text('alamat_kirim');                 // snapshot alamat saat beli
            $table->string('status')->default('unpaid');  // lihat Order model
            $table->string('no_resi')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
