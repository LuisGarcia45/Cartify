<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_promotions', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
            $table->index(['restaurant_id', 'scope_type', 'product_id'], 'order_promotions_restaurant_scope_product_index');
        });
    }

    public function down(): void
    {
        Schema::table('order_promotions', function (Blueprint $table) {
            $table->dropIndex('order_promotions_restaurant_scope_product_index');
            $table->dropConstrainedForeignId('product_id');
        });
    }
};