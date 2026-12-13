<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table): void {
            $table->enum('status_pembayaran', ['pending', 'paid', 'expired', 'cancelled', 'refunded'])
                ->default('pending')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table): void {
            $table->enum('status_pembayaran', ['pending', 'paid', 'expired', 'cancelled'])
                ->default('pending')
                ->change();
        });
    }
};
