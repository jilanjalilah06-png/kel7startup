<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->decimal('harga', 15, 2);      // tipe DECIMAL utk uang, bukan integer!
            $table->integer('stok')->default(0);
            $table->integer('berat')->default(500); // gram, untuk ongkir
            $table->string('kategori')->nullable();
            $table->string('foto')->nullable();     // path file foto
            $table->boolean('is_active')->default(true); // "hapus" = nonaktifkan
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
