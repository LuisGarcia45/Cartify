<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Combo extends Model
{
    protected $fillable = [
        'restaurant_id',
        'name',
        'description',
        'price',
        'image_path',
        'is_available',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_available' => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Combo $combo) {
            if ($combo->sort_order === null) {
                $combo->sort_order = (int) static::where('restaurant_id', $combo->restaurant_id)->max('sort_order') + 1;
            }
        });
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function comboItems(): HasMany
    {
        return $this->hasMany(ComboItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    public function canFulfillQuantity(int $quantity = 1): bool
    {
        if (! $this->is_available) {
            return false;
        }

        $requestedQuantity = max(1, $quantity);
        $comboItems = $this->relationLoaded('comboItems') ? $this->comboItems : $this->comboItems()->with('product')->get();

        if ($comboItems->isEmpty()) {
            return false;
        }

        foreach ($comboItems as $comboItem) {
            $product = $comboItem->product;

            if (! $product || ! $product->canFulfillQuantity($requestedQuantity * (int) $comboItem->quantity)) {
                return false;
            }
        }

        return true;
    }

    public function isPubliclyVisible(int $quantity = 1): bool
    {
        $comboItems = $this->relationLoaded('comboItems') ? $this->comboItems : $this->comboItems()->with('product')->get();

        if ($comboItems->isEmpty()) {
            return false;
        }

        foreach ($comboItems as $comboItem) {
            $product = $comboItem->product;

            if (! $product || ! $product->is_available) {
                return false;
            }
        }

        return $this->canFulfillQuantity($quantity);
    }

    public function summaryLabel(): string
    {
        $comboItems = $this->relationLoaded('comboItems') ? $this->comboItems : $this->comboItems()->with('product')->get();

        return $comboItems
            ->map(function (ComboItem $item) {
                $name = $item->product?->name ?? 'Producto';

                return $item->quantity > 1
                    ? $item->quantity.' x '.$name
                    : $name;
            })
            ->implode(' · ');
    }
}