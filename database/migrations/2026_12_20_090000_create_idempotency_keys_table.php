<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->string('key');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('request_hash', 64);
            $table->enum('status', ['processing', 'completed']);
            $table->unsignedSmallInteger('response_status')->nullable();
            // Terenkripsi (bisa memuat phone/email/NIK), jadi lebih panjang dari body aslinya.
            $table->longText('response_body')->nullable();
            $table->string('response_location', 2048)->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamps();

            $table->unique(['user_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
    }
};
