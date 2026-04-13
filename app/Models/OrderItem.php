<?php

// app/Models/OrderItem.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class OrderItem extends Model
{
    public const TYPE_PRODUCT = 'product';
    public const TYPE_COMBO = 'combo';

    protected static ?bool $hasItemNameColumn = null;

    protected $fillable = [
        'order_id',
        'product_id',
        'combo_id',
        'item_type',
        'item_name',
        'quantity',
        'unit_price',
        'subtotal',
        'notes'
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $item): void {
            if (! filled($item->getAttributes()['item_type'] ?? null)) {
                $item->item_type = $item->combo_id ? self::TYPE_COMBO : self::TYPE_PRODUCT;
            }

            if (! self::hasItemNameColumn()) {
                unset($item->attributes['item_name']);

                return;
            }

            if (filled($item->item_name)) {
                return;
            }

            if ($item->item_type === self::TYPE_COMBO && $item->combo_id) {
                $item->item_name = Combo::query()->whereKey($item->combo_id)->value('name');

                return;
            }

            if ($item->product_id) {
                $item->item_name = Product::query()->whereKey($item->product_id)->value('name');
            }
        });
    }

    public static function relationSelect(array $columns, string $relation = 'items'): string
    {
        $selectedColumns = array_values(array_filter(
            $columns,
            fn (string $column) => $column !== 'item_name' || self::hasItemNameColumn()
        ));

        return $relation.':'.implode(',', $selectedColumns);
    }

    public static function creationAttributes(array $attributes): array
    {
        if (! self::hasItemNameColumn()) {
            unset($attributes['item_name']);
        }

        return $attributes;
    }

    public static function hasItemNameColumn(): bool
    {
        return self::$hasItemNameColumn ??= Schema::hasColumn('order_items', 'item_name');
    }

    public static function forgetItemNameColumnCache(): void
    {
        self::$hasItemNameColumn = null;
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function combo()
    {
        return $this->belongsTo(Combo::class);
    }

    public function getItemTypeAttribute(): string
    {
        return $this->attributes['item_type']
            ?? ($this->combo_id ? self::TYPE_COMBO : self::TYPE_PRODUCT);
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->item_name
            ?? $this->combo?->name
            ?? $this->product?->name
            ?? 'Elemento del pedido';
    }
}