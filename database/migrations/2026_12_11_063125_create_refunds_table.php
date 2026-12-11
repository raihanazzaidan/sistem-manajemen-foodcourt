<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_transaksi')->constrained('transaksis')->cascadeOnDelete();
            $table->foreignId('id_pembeli')->constrained('users')->cascadeOnDelete();
            $table->foreignId('id_stan')->nullable()->constrained('stans')->nullOnDelete();
            $table->string('kode_transaksi');
            $table->text('alasan');
            $table->unsignedBigInteger('nominal');
            $table->string('status', 32)->default('pending');
            $table->text('alasan_penolakan')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
