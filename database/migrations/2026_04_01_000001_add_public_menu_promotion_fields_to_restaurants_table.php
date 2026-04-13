<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table): void {
            $table->string('public_menu_promo_badge', 60)->nullable()->after('logo');
            $table->string('public_menu_promo_title')->nullable()->after('public_menu_promo_badge');
            $table->text('public_menu_promo_body')->nullable()->after('public_menu_promo_title');
        });
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table): void {
            $table->dropColumn([
                'public_menu_promo_badge',
                'public_menu_promo_title',
                'public_menu_promo_body',
            ]);
        });
    }
};