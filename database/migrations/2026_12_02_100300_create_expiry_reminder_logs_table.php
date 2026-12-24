<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tracking idempotency pengiriman reminder (docs/prd/feature/12-expiry-reminder.md
     * OQ-EXP-01, BR-EXP-01/04): reminder hanya dikirim sekali seumur record di H-30,
     * unique(source_type, source_id) menegakkan itu.
     */
    public function up(): void
    {
        Schema::create('expiry_reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->string('source_type');
            $table->unsignedBigInteger('source_id');
            $table->dateTime('reminded_at');
            $table->timestamps();

            $table->unique(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expiry_reminder_logs');
    }
};
