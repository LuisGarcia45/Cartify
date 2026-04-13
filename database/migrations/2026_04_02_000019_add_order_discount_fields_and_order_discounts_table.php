<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('subtotal_before_discounts', 10, 2)->default(0)->after('total');
            $table->decimal('discount_total', 10, 2)->default(0)->after('subtotal_before_discounts');
        });

        Schema::create('order_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('type', 20);
            $table->decimal('value', 10, 2);
            $table->decimal('amount', 10, 2)->default(0);
            $table->text('reason')->nullable();
            $table->foreignId('applied_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_automatic')->default(false);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_discounts');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['subtotal_before_discounts', 'discount_total']);
        });
    }
};
