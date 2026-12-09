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
        Schema::table('pesanans', function (Blueprint $table) {
            $table->foreignId('id_transaksi')->nullable()->after('id')->constrained('transaksis')->nullOnDelete();
            $table->enum('status_settlement', ['belum_dicairkan', 'sudah_dicairkan'])->default('belum_dicairkan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropForeign(['id_transaksi']);
            $table->dropColumn(['id_transaksi', 'status_settlement']);
        });
    }
};
