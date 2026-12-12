<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('stans', 'alamat')) {
            Schema::table('stans', function (Blueprint $table) {
                $table->text('alamat')->nullable()->after('phone');
            });
        }
    }

    public function down(): void
    {
        // Intentionally retained to avoid removing an address column that may
        // already exist in a local branch or contain outlet data.
    }
};
