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
        Schema::table('transaksis', function (Blueprint $table): void {
            $table->string('payment_gateway')->nullable()->default('midtrans')->after('status');
            $table->text('payment_url')->nullable()->after('qr_url');
            $table->string('payment_reference')->nullable()->after('payment_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table): void {
            $table->dropColumn(['payment_gateway', 'payment_url', 'payment_reference']);
        });
    }
};
