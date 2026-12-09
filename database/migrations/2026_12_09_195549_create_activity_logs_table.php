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
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_user')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pengguna');
            $table->string('peran', 50);
            $table->string('aktivitas');
            $table->string('objek', 100);
            $table->enum('jenis', ['Tambah', 'Ubah', 'Hapus', 'Pulihkan', 'Login']);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['jenis', 'created_at']);
            $table->index('pengguna');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
