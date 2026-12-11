<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_tenants', function (Blueprint $table) {
            $table->string('kode_pendaftaran', 40)->nullable()->unique()->after('id');
            $table->string('password')->nullable()->after('email');
            $table->string('ktp_number', 32)->nullable()->after('phone');
            $table->text('description')->nullable()->after('category');
            $table->string('logo_path')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_tenants', function (Blueprint $table) {
            $table->dropUnique(['kode_pendaftaran']);
            $table->dropColumn([
                'kode_pendaftaran',
                'password',
                'ktp_number',
                'description',
                'logo_path',
            ]);
        });
    }
};
