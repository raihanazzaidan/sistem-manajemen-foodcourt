<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stans', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('kategori');
            $table->string('bank_name', 100)->nullable()->after('logo');
            $table->string('bank_account_name')->nullable()->after('bank_name');
            $table->string('bank_account_number', 50)->nullable()->after('bank_account_name');
            $table->string('bank_account_status', 32)->default('belum_diisi')->after('bank_account_number');
            $table->text('bank_account_note')->nullable()->after('bank_account_status');
            $table->timestamp('bank_account_verified_at')->nullable()->after('bank_account_note');
        });
    }

    public function down(): void
    {
        Schema::table('stans', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'bank_name',
                'bank_account_name',
                'bank_account_number',
                'bank_account_status',
                'bank_account_note',
                'bank_account_verified_at',
            ]);
        });
    }
};
