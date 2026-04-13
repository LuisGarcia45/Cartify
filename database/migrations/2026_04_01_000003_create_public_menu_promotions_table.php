<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_menu_promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->string('badge', 60)->nullable();
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->string('theme', 40)->default('emerald');
            $table->string('layout_variant', 40)->default('spotlight');
            $table->string('image_path')->nullable();
            $table->string('cta_label', 80)->nullable();
            $table->string('cta_url', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();

            $table->index(['restaurant_id', 'is_active', 'sort_order'], 'public_menu_promotions_restaurant_active_sort_idx');
        });

        $restaurants = DB::table('restaurants')
            ->select([
                'id',
                'public_menu_promo_badge',
                'public_menu_promo_title',
                'public_menu_promo_body',
                'public_menu_promo_starts_at',
                'public_menu_promo_ends_at',
                'public_menu_promo_theme',
                'public_menu_promo_image',
                'public_menu_promo_cta_label',
                'public_menu_promo_cta_url',
            ])
            ->get();

        $now = now();

        foreach ($restaurants as $restaurant) {
            $hasContent = $restaurant->public_menu_promo_badge
                || $restaurant->public_menu_promo_title
                || $restaurant->public_menu_promo_body
                || $restaurant->public_menu_promo_image
                || $restaurant->public_menu_promo_cta_label
                || $restaurant->public_menu_promo_cta_url;

            if (! $hasContent) {
                continue;
            }

            DB::table('public_menu_promotions')->insert([
                'restaurant_id' => $restaurant->id,
                'badge' => $restaurant->public_menu_promo_badge,
                'title' => $restaurant->public_menu_promo_title,
                'body' => $restaurant->public_menu_promo_body,
                'starts_at' => $restaurant->public_menu_promo_starts_at,
                'ends_at' => $restaurant->public_menu_promo_ends_at,
                'theme' => $restaurant->public_menu_promo_theme ?: 'emerald',
                'layout_variant' => 'spotlight',
                'image_path' => $restaurant->public_menu_promo_image,
                'cta_label' => $restaurant->public_menu_promo_cta_label,
                'cta_url' => $restaurant->public_menu_promo_cta_url,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('public_menu_promotions');
    }
};