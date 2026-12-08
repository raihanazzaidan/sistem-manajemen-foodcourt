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
        Schema::create('item_keranjangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_keranjang')->constrained('keranjangs')->cascadeOnDelete();
            $table->foreignId('id_menu')->constrained('menus')->cascadeOnDelete();
            $table->integer('jumlah');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_keranjangs');
    }
};
