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
        Schema::create('pesanans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pembeli')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('id_stan')->nullable()->constrained('stans')->nullOnDelete();
            $table->foreignId('id_meja')->nullable()->constrained('mejas')->nullOnDelete();
            $table->string('nomor_antrean');
            $table->enum('tipe_order', ['dine-in', 'take-away']);
            $table->enum('tipe_pesanan', ['walk-in', 'online']);
            $table->enum('status', ['menunggu pembayaran', 'sedang diproses', 'siap diambil', 'selesai', 'dibatalkan'])->default('menunggu pembayaran');
            $table->decimal('total_harga', 12, 2);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pesanans');
    }
};
