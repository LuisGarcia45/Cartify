<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_menu_promotions', function (Blueprint $table) {
            $table->boolean('image_as_background')->default(false)->after('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('public_menu_promotions', function (Blueprint $table) {
            $table->dropColumn('image_as_background');
        });
    }
};