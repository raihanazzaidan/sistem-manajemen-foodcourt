<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_pembayarans', function (Blueprint $table) {
            $table->id();
            $table->boolean('qris_enabled')->default(true);
            $table->unsignedInteger('qris_expiry_minutes')->default(15);
            $table->unsignedInteger('payment_timeout_minutes')->default(15);
            $table->boolean('auto_cancel_expired')->default(true);
            $table->boolean('allow_repayment')->default(true);
            $table->unsignedTinyInteger('max_payment_attempts')->default(2);
            $table->text('payment_instructions')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_pembayarans');
    }
};
