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
        foreach (['stans', 'menus', 'mejas'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['stans', 'menus', 'mejas'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['deleted_by']);
                $table->dropSoftDeletes();
                $table->dropColumn('deleted_by');
            });
        }
    }
};
