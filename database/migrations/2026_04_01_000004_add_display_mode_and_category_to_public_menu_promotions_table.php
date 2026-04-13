<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_menu_promotions', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('restaurant_id')->constrained()->nullOnDelete();
            $table->string('display_mode', 40)->default('inline')->after('layout_variant');
        });
    }

    public function down(): void
    {
        Schema::table('public_menu_promotions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn('display_mode');
        });
    }
};