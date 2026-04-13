<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_promotions', function (Blueprint $table) {
            $table->string('promotion_mechanic', 30)->default('discount')->after('is_active');
            $table->unsignedInteger('trigger_quantity')->nullable()->after('discount_value');
            $table->unsignedInteger('charged_quantity')->nullable()->after('trigger_quantity');
        });
    }

    public function down(): void
    {
        Schema::table('order_promotions', function (Blueprint $table) {
            $table->dropColumn(['promotion_mechanic', 'trigger_quantity', 'charged_quantity']);
        });
    }
};