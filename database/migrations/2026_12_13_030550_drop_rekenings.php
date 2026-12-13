<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('rekenings');
    }

    public function down(): void
    {
        if (! Schema::hasTable('rekenings')) {
            Schema::create('rekenings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('id_user')->constrained('users')->onDelete('cascade');
                $table->decimal('saldo', 15, 2)->default(0);
                $table->timestamps();
            });
        }
    }
};
