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
        Schema::create('favorits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_user')->constrained('users')->cascadeOnDelete();
            $table->foreignId('id_menu')->nullable()->constrained('menus')->cascadeOnDelete();
            $table->foreignId('id_stan')->nullable()->constrained('stans')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['id_user', 'id_menu']);
            $table->unique(['id_user', 'id_stan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('favorits');
    }
};
