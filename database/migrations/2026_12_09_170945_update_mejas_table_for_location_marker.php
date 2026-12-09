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
        Schema::table('mejas', function (Blueprint $table) {
            $table->string('keterangan')->nullable()->after('nomor');
            $table->boolean('is_active')->default(true)->after('keterangan');

            if (Schema::hasColumn('mejas', 'status')) {
                $table->dropColumn('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mejas', function (Blueprint $table) {
            $table->enum('status', ['tersedia', 'tidak tersedia'])->default('tersedia')->after('nomor');
            $table->dropColumn(['keterangan', 'is_active']);
        });
    }
};
