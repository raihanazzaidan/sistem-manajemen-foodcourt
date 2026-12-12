<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_stans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_stan')->unique()->constrained('stans')->cascadeOnDelete();
            $table->boolean('is_open')->default(true);
            $table->json('jam_operasional');
            $table->json('jadwal_khusus')->nullable();
            $table->string('estimasi_siap', 30)->default('10-15 mnt');
            $table->boolean('layanan_takeaway')->default(true);
            $table->boolean('layanan_dinein')->default(true);
            $table->boolean('suara_notif')->default(true);
            $table->text('catatan_pembeli')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_stans');
    }
};
