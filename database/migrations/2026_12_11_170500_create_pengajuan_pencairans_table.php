<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_pencairans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pengajuan', 50)->unique();
            $table->foreignId('id_stan')->constrained('stans')->cascadeOnDelete();
            $table->foreignId('id_user')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('jumlah_pesanan');
            $table->unsignedBigInteger('total_nominal');
            $table->json('pesanan_ids');
            $table->string('bank_name', 100);
            $table->string('bank_account_name', 255);
            $table->string('bank_account_number', 50);
            $table->text('catatan_tenant')->nullable();
            $table->string('status', 32)->default('menunggu');
            $table->text('catatan_admin')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['id_stan', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_pencairans');
    }
};
