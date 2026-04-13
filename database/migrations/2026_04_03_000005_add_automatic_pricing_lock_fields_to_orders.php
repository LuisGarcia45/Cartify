<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('automatic_pricing_locked_at')->nullable()->after('collected_by_user_id');
            $table->foreignId('automatic_pricing_locked_by_user_id')->nullable()->after('automatic_pricing_locked_at')->constrained('users')->nullOnDelete();
            $table->text('automatic_pricing_lock_reason')->nullable()->after('automatic_pricing_locked_by_user_id');
            $table->index(['restaurant_id', 'automatic_pricing_locked_at']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['restaurant_id', 'automatic_pricing_locked_at']);
            $table->dropConstrainedForeignId('automatic_pricing_locked_by_user_id');
            $table->dropColumn(['automatic_pricing_locked_at', 'automatic_pricing_lock_reason']);
        });
    }
};