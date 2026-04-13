<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'image_path',
        'is_available',
        'tracks_stock',
        'stock_quantity',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_available' => 'boolean',
        'tracks_stock' => 'boolean',
        'stock_quantity' => 'integer',
    ];

    /**
     * Un producto pertenece a una categoría
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Restaurante al que pertenece el producto (vía categoría).
     */
    public function restaurant(): HasOneThrough
    {
        return $this->hasOneThrough(
            Restaurant::class,
            Category::class,
            'id',
            'id',
            'category_id',
            'restaurant_id',
        );
    }

    public function comboItems(): HasMany
    {
        return $this->hasMany(ComboItem::class);
    }

    /**
     * Scope para productos disponibles
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query
            ->where($this->qualifyColumn('is_available'), true)
            ->where(function (Builder $query) {
                $query->where($this->qualifyColumn('tracks_stock'), false)
                    ->orWhere(function (Builder $query) {
                        $query->where($this->qualifyColumn('tracks_stock'), true)
                            ->where($this->qualifyColumn('stock_quantity'), '>', 0);
                    });
            });
    }

    public function usesStockTracking(): bool
    {
        return (bool) $this->tracks_stock;
    }

    public function hasStock(): bool
    {
        return ! $this->usesStockTracking() || (int) $this->stock_quantity > 0;
    }

    public function canFulfillQuantity(int $quantity = 1): bool
    {
        if (! $this->is_available) {
            return false;
        }

        if (! $this->usesStockTracking()) {
            return true;
        }

        return (int) $this->stock_quantity >= max(1, $quantity);
    }

    public function stockStatusLabel(): string
    {
        if (! $this->usesStockTracking()) {
            return 'Sin control de existencias';
        }

        $stock = (int) $this->stock_quantity;

        if ($stock <= 0) {
            return 'Sin existencias';
        }

        return 'Disponibles: '.$stock;
    }
}
