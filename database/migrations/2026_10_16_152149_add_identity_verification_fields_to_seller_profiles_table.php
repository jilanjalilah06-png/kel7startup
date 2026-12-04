<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('seller_profiles', function (Blueprint $table) {
            $table->string('identity_verification_status', 20)->default('not_submitted')->index();
            $table->string('identity_document_path')->nullable();
            $table->string('face_photo_path')->nullable();
            $table->text('verification_note')->nullable();
            $table->timestamp('verification_submitted_at')->nullable();
            $table->timestamp('verification_reviewed_at')->nullable();
        });

        DB::table('seller_profiles')
            ->where('is_verified', true)
            ->update(['identity_verification_status' => 'approved']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seller_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'identity_verification_status',
                'identity_document_path',
                'face_photo_path',
                'verification_note',
                'verification_submitted_at',
                'verification_reviewed_at',
            ]);
        });
    }
};
