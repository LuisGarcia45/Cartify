<?php

use App\Models\Restaurant;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('public_menu_header_background', 7)
                ->nullable()
                ->after('logo');
            $table->string('public_menu_main_background', 7)
                ->nullable()
                ->after('public_menu_header_background');
        });

        DB::table('restaurants')
            ->whereNull('public_menu_header_background')
            ->update(['public_menu_header_background' => Restaurant::DEFAULT_PUBLIC_MENU_HEADER_BACKGROUND]);

        DB::table('restaurants')
            ->whereNull('public_menu_main_background')
            ->update(['public_menu_main_background' => Restaurant::DEFAULT_PUBLIC_MENU_MAIN_BACKGROUND]);
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn(['public_menu_header_background', 'public_menu_main_background']);
        });
    }
};
