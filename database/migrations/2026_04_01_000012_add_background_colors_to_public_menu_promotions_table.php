<?php

use App\Models\PublicMenuPromotion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_menu_promotions', function (Blueprint $table) {
            $table->string('background_color_start', 7)->nullable()->after('display_mode');
            $table->string('background_color_end', 7)->nullable()->after('background_color_start');
        });

        foreach (PublicMenuPromotion::query()->select(['id', 'theme'])->cursor() as $promotion) {
            $defaults = PublicMenuPromotion::themeBackgroundDefaults($promotion->theme);

            DB::table('public_menu_promotions')
                ->where('id', $promotion->id)
                ->update([
                    'background_color_start' => $defaults['start'],
                    'background_color_end' => $defaults['end'],
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('public_menu_promotions', function (Blueprint $table) {
            $table->dropColumn([
                'background_color_start',
                'background_color_end',
            ]);
        });
    }
};
