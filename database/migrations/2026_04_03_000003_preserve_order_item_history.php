<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('item_name')->nullable()->after('combo_id');
            $table->dropForeign(['product_id']);
        });

        $productNames = DB::table('products')->pluck('name', 'id');
        $comboNames = DB::table('combos')->pluck('name', 'id');

        DB::table('order_items')
            ->select(['id', 'product_id', 'combo_id'])
            ->orderBy('id')
            ->get()
            ->each(function (object $item) use ($productNames, $comboNames): void {
                $name = $item->combo_id
                    ? $comboNames->get($item->combo_id)
                    : $productNames->get($item->product_id);

                if (! $name) {
                    return;
                }

                DB::table('order_items')
                    ->where('id', $item->id)
                    ->update(['item_name' => $name]);
            });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('item_name');
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });
    }
};