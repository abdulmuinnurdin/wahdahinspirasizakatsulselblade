<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Perangkat Terdaftar (docs/prd/feature/21-notification-locale-web-android.md Q8): token FCM per
     * HP. Satu token hanya milik satu user (unique), satu user boleh banyak token. Token bukan
     * PII, jadi tidak dienkripsi (dan harus bisa dicari untuk upsert).
     */
    public function up(): void
    {
        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token', 512)->unique();
            $table->string('platform', 20);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_tokens');
    }
};
