<?php

use App\Models\Restaurant;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('public_menu_hero_gradient_from', 7)->nullable()->after('public_menu_hero_body');
            $table->string('public_menu_hero_gradient_via', 7)->nullable()->after('public_menu_hero_gradient_from');
            $table->string('public_menu_hero_gradient_to', 7)->nullable()->after('public_menu_hero_gradient_via');
        });

        DB::table('restaurants')->update([
            'public_menu_hero_gradient_from' => Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_FROM,
            'public_menu_hero_gradient_via' => Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_VIA,
            'public_menu_hero_gradient_to' => Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_TO,
        ]);
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn([
                'public_menu_hero_gradient_from',
                'public_menu_hero_gradient_via',
                'public_menu_hero_gradient_to',
            ]);
        });
    }
};
