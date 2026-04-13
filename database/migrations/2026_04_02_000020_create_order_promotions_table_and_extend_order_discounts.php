<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('public_menu_promotion_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->string('scope_type', 20)->default('order');
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('discount_type', 20);
            $table->decimal('discount_value', 10, 2);
            $table->decimal('minimum_order_subtotal', 10, 2)->default(0);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['restaurant_id', 'is_active']);
            $table->unique('public_menu_promotion_id');
        });

        Schema::table('order_discounts', function (Blueprint $table) {
            $table->foreignId('order_promotion_id')->nullable()->after('order_id')->constrained()->nullOnDelete();
            $table->timestamp('revoked_at')->nullable()->after('meta');
            $table->foreignId('revoked_by_user_id')->nullable()->after('revoked_at')->constrained('users')->nullOnDelete();
            $table->text('revocation_reason')->nullable()->after('revoked_by_user_id');
            $table->index(['order_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::table('order_discounts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_promotion_id');
            $table->dropConstrainedForeignId('revoked_by_user_id');
            $table->dropColumn(['revoked_at', 'revocation_reason']);
        });

        Schema::dropIfExists('order_promotions');
    }
};
