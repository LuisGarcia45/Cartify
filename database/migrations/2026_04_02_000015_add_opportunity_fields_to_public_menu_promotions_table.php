<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_menu_promotions', function (Blueprint $table) {
            $table->string('opportunity_primary_icon', 40)->nullable()->after('decoration_style');
            $table->string('opportunity_primary_label', 40)->nullable()->after('opportunity_primary_icon');
            $table->string('opportunity_primary_value', 140)->nullable()->after('opportunity_primary_label');
            $table->string('opportunity_secondary_icon', 40)->nullable()->after('opportunity_primary_value');
            $table->string('opportunity_secondary_label', 40)->nullable()->after('opportunity_secondary_icon');
            $table->string('opportunity_secondary_value', 140)->nullable()->after('opportunity_secondary_label');
        });
    }

    public function down(): void
    {
        Schema::table('public_menu_promotions', function (Blueprint $table) {
            $table->dropColumn([
                'opportunity_primary_icon',
                'opportunity_primary_label',
                'opportunity_primary_value',
                'opportunity_secondary_icon',
                'opportunity_secondary_label',
                'opportunity_secondary_value',
            ]);
        });
    }
};
