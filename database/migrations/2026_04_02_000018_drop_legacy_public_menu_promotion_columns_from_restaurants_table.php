<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn([
                'public_menu_promo_badge',
                'public_menu_promo_title',
                'public_menu_promo_body',
                'public_menu_promo_starts_at',
                'public_menu_promo_ends_at',
                'public_menu_promo_theme',
                'public_menu_promo_image',
                'public_menu_promo_cta_label',
                'public_menu_promo_cta_url',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('public_menu_promo_badge', 60)->nullable()->after('logo');
            $table->string('public_menu_promo_title')->nullable()->after('public_menu_promo_badge');
            $table->text('public_menu_promo_body')->nullable()->after('public_menu_promo_title');
            $table->date('public_menu_promo_starts_at')->nullable()->after('public_menu_promo_body');
            $table->date('public_menu_promo_ends_at')->nullable()->after('public_menu_promo_starts_at');
            $table->string('public_menu_promo_theme', 40)->nullable()->after('public_menu_promo_ends_at');
            $table->string('public_menu_promo_image')->nullable()->after('public_menu_promo_theme');
            $table->string('public_menu_promo_cta_label', 80)->nullable()->after('public_menu_promo_image');
            $table->string('public_menu_promo_cta_url', 500)->nullable()->after('public_menu_promo_cta_label');
        });
    }
};
