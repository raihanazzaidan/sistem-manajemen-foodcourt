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
        Schema::create('menu_addon_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_group')->constrained('menu_addon_groups')->cascadeOnDelete();
            $table->string('nama_opsi');
            $table->decimal('harga_tambahan', 12, 2)->default(0);
            $table->boolean('is_available')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menu_addon_options');
    }
};
