<?php

use App\Models\OrderItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('item_type')->nullable()->after('combo_id');
        });

        DB::table('order_items')
            ->select(['id', 'combo_id'])
            ->orderBy('id')
            ->get()
            ->each(function (object $item): void {
                DB::table('order_items')
                    ->where('id', $item->id)
                    ->update([
                        'item_type' => $item->combo_id ? OrderItem::TYPE_COMBO : OrderItem::TYPE_PRODUCT,
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('item_type');
        });
    }
};