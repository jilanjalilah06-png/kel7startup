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
        Schema::table('conversations', function (Blueprint $table) {
            $table->timestamp('hidden_by_buyer_at')->nullable();
            $table->timestamp('hidden_by_seller_at')->nullable();
            $table->timestamp('blocked_by_buyer_at')->nullable();
            $table->timestamp('blocked_by_seller_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn([
                'hidden_by_buyer_at',
                'hidden_by_seller_at',
                'blocked_by_buyer_at',
                'blocked_by_seller_at',
            ]);
        });
    }
};
