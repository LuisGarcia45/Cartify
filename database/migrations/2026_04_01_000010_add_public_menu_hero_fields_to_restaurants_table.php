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
            $table->string('public_menu_hero_kicker')->nullable()->after('public_menu_main_background');
            $table->string('public_menu_hero_title')->nullable()->after('public_menu_hero_kicker');
            $table->text('public_menu_hero_body')->nullable()->after('public_menu_hero_title');
        });

        DB::table('restaurants')
            ->whereNull('public_menu_hero_kicker')
            ->update(['public_menu_hero_kicker' => Restaurant::DEFAULT_PUBLIC_MENU_HERO_KICKER]);

        DB::table('restaurants')
            ->whereNull('public_menu_hero_title')
            ->update(['public_menu_hero_title' => Restaurant::DEFAULT_PUBLIC_MENU_HERO_TITLE]);

        DB::table('restaurants')
            ->whereNull('public_menu_hero_body')
            ->update(['public_menu_hero_body' => Restaurant::DEFAULT_PUBLIC_MENU_HERO_BODY]);
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn(['public_menu_hero_kicker', 'public_menu_hero_title', 'public_menu_hero_body']);
        });
    }
};
