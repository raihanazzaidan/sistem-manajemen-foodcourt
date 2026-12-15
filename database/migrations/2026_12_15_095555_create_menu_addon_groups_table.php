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
        Schema::create('menu_addon_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_menu')->constrained('menus')->cascadeOnDelete();
            $table->string('nama_grup');
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('min_pilih')->default(0);
            $table->unsignedInteger('max_pilih')->default(1);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menu_addon_groups');
    }
};
