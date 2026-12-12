<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('menus', 'deskripsi')) {
            Schema::table('menus', function (Blueprint $table) {
                $table->text('deskripsi')->nullable()->after('nama_menu');
            });
        }
    }

    public function down(): void
    {
        // Intentionally retained: the column may have been created by an earlier
        // local migration. Dropping it here could remove existing menu descriptions.
    }
};
