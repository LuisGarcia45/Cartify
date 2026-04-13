<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_menu_promotions', function (Blueprint $table) {
            $table->string('opportunity_primary_custom_icon_path')->nullable()->after('opportunity_primary_value');
            $table->string('opportunity_secondary_custom_icon_path')->nullable()->after('opportunity_secondary_value');
        });
    }

    public function down(): void
    {
        Schema::table('public_menu_promotions', function (Blueprint $table) {
            $table->dropColumn([
                'opportunity_primary_custom_icon_path',
                'opportunity_secondary_custom_icon_path',
            ]);
        });
    }
};
