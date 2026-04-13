<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    public const ICON_ALIASES = [
        'mdi:cupcake-outline' => 'mdi:cake-variant',
        'mdi:cupcake' => 'mdi:cake-variant',
    ];

    public const ICON_OPTIONS = [
        'mdi:silverware-fork-knife' => 'Cubiertos',
        'mdi:cup-outline' => 'Bebidas',
        'mdi:coffee-outline' => 'Cafe y desayuno',
        'mdi:hamburger' => 'Hamburguesas y sandwiches',
        'mdi:food-steak' => 'Carnes y parrilla',
        'mdi:pasta' => 'Pastas',
        'mdi:noodles' => 'Sopas y ramen',
        'mdi:food-apple-outline' => 'Ensaladas',
        'mdi:cake-variant' => 'Postres',
        'mdi:food-croissant' => 'Entradas y piqueos',
        'mdi:pizza' => 'Pizzas',
        'mdi:ice-cream' => 'Helados',
    ];

    protected $fillable = [
        'restaurant_id',
        'name',
        'sort_order',
        'icon',
        'accent_color',
    ];

    /**
     * Una categoría pertenece a un restaurante
     */
    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    /**
     * Una categoría tiene muchos productos
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class)->orderBy('name');
    }

    public static function normalizeIcon(?string $icon): ?string
    {
        if (! $icon) {
            return null;
        }

        return static::ICON_ALIASES[$icon] ?? $icon;
    }

    public function getResolvedIconAttribute(): ?string
    {
        return static::normalizeIcon($this->icon);
    }

    /**
     * Asignar sort_order automáticamente si no existe
     */
    public static function boot()
    {
        parent::boot();

        static::creating(function ($category) {
            if (is_null($category->sort_order)) {
                $maxOrder = static::where('restaurant_id', $category->restaurant_id)
                    ->max('sort_order');
                $category->sort_order = ($maxOrder ?? 0) + 1;
            }
        });
    }
}
