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
        Schema::table('item_keranjangs', function (Blueprint $table) {
            $table->json('addons')->nullable()->after('catatan');
            $table->string('addon_signature', 64)->nullable()->after('addons');
        });

        Schema::table('menu_pesanans', function (Blueprint $table) {
            $table->json('addons')->nullable()->after('catatan');
            $table->decimal('harga_addons', 12, 2)->default(0)->after('addons');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('item_keranjangs', function (Blueprint $table) {
            $table->dropColumn(['addons', 'addon_signature']);
        });

        Schema::table('menu_pesanans', function (Blueprint $table) {
            $table->dropColumn(['addons', 'harga_addons']);
        });
    }
};
