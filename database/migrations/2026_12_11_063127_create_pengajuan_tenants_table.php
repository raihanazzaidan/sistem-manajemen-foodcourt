<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_user')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('id_stan')->nullable()->constrained('stans')->nullOnDelete();
            $table->string('owner_name');
            $table->string('business_name');
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('category', 100);
            $table->string('status', 32)->default('terkirim');
            $table->text('note')->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_name')->nullable();
            $table->string('bank_account_number', 50)->nullable();
            $table->string('bank_account_status', 32)->default('belum_diisi');
            $table->text('bank_account_note')->nullable();
            $table->timestamp('bank_account_verified_at')->nullable();
            $table->json('documents')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_tenants');
    }
};
