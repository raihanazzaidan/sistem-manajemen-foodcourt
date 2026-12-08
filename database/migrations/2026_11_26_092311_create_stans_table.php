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
        Schema::create('stans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_stan');
            $table->foreignId('id_pemilik')->constrained('users')->cascadeOnDelete();
            $table->text('deskripsi')->nullable();
            $table->string('kategori')->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('nonaktif');
            $table->string('logo')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stans');
    }
};
