<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->index(['restaurant_id', 'sort_order'], 'categories_restaurant_sort_order_idx');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['category_id', 'is_available', 'name'], 'products_category_available_name_idx');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['restaurant_id', 'created_at'], 'orders_restaurant_created_at_idx');
            $table->index(['restaurant_id', 'status', 'created_at'], 'orders_restaurant_status_created_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_restaurant_status_created_at_idx');
            $table->dropIndex('orders_restaurant_created_at_idx');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_category_available_name_idx');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('categories_restaurant_sort_order_idx');
        });
    }
};