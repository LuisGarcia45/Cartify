<?php

namespace App\Services;

use App\Models\Combo;
use App\Models\Product;
use App\Models\Restaurant;
use Illuminate\Support\Collection;
use RuntimeException;

class ProductInventoryService
{
    public function requestedQuantities(array $items, ?Collection $combos = null): Collection
    {
        return collect($items)
            ->flatMap(function (array $item) use ($combos) {
                $itemType = (string) ($item['item_type'] ?? 'product');
                $quantity = max(1, (int) ($item['quantity'] ?? 0));

                if ($itemType === 'combo') {
                    $combo = $combos?->get((int) ($item['combo_id'] ?? 0));

                    if (! $combo) {
                        return [];
                    }

                    return $combo->comboItems->map(fn ($comboItem) => [
                        'product_id' => (int) $comboItem->product_id,
                        'quantity' => $quantity * (int) $comboItem->quantity,
                    ]);
                }

                return [[
                    'product_id' => (int) ($item['product_id'] ?? 0),
                    'quantity' => $quantity,
                ]];
            })
            ->filter(fn (array $item) => (int) $item['product_id'] > 0)
            ->groupBy(fn (array $item) => (int) $item['product_id'])
            ->map(fn (Collection $group) => (int) $group->sum(fn (array $item) => (int) $item['quantity']))
            ->sortKeys();
    }

    public function restaurantProduct(Restaurant $restaurant, int $productId, bool $lockForUpdate = false): ?Product
    {
        $query = $restaurant->products()
            ->select('products.*')
            ->where('products.id', $productId);

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function restaurantProductsForItems(Restaurant $restaurant, array $items, bool $lockForUpdate = false, ?Collection $combos = null): Collection
    {
        $requestedQuantities = $this->requestedQuantities($items, $combos);

        if ($requestedQuantities->isEmpty()) {
            return collect();
        }

        $query = $restaurant->products()
            ->select('products.*')
            ->whereIn('products.id', $requestedQuantities->keys()->all());

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get()->keyBy('id');
    }

    public function restaurantCombo(Restaurant $restaurant, int $comboId): ?Combo
    {
        return $restaurant->combos()
            ->with(['comboItems.product.category'])
            ->whereKey($comboId)
            ->first();
    }

    public function restaurantCombosForItems(Restaurant $restaurant, array $items): Collection
    {
        $comboIds = collect($items)
            ->filter(fn (array $item) => (string) ($item['item_type'] ?? 'product') === 'combo')
            ->pluck('combo_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($comboIds->isEmpty()) {
            return collect();
        }

        return $restaurant->combos()
            ->with(['comboItems.product.category'])
            ->whereIn('combos.id', $comboIds->all())
            ->get()
            ->keyBy('id');
    }

    public function availabilityMessage(?Product $product, int $quantity = 1): ?string
    {
        if (! $product) {
            return 'El producto ya no existe en el menú.';
        }

        $quantity = max(1, $quantity);

        if (! $product->is_available) {
            return $product->name.' no está disponible.';
        }

        if (! $product->usesStockTracking()) {
            return null;
        }

        $stock = (int) $product->stock_quantity;

        if ($stock <= 0) {
            return $product->name.' no tiene existencias.';
        }

        if ($stock < $quantity) {
            if ($stock === 1) {
                return 'Solo queda 1 unidad de '.$product->name.'.';
            }

            return 'Solo quedan '.$stock.' unidades de '.$product->name.'.';
        }

        return null;
    }

    public function comboAvailabilityMessage(?Combo $combo, int $quantity = 1): ?string
    {
        if (! $combo) {
            return 'El combo ya no existe en el menú.';
        }

        if (! $combo->is_available) {
            return $combo->name.' no está disponible.';
        }

        if ($combo->comboItems->isEmpty()) {
            return $combo->name.' no tiene productos configurados.';
        }

        $requestedQuantity = max(1, $quantity);

        foreach ($combo->comboItems as $comboItem) {
            $product = $comboItem->product;
            $message = $this->availabilityMessage($product, $requestedQuantity * (int) $comboItem->quantity);

            if ($message) {
                return 'Combo '.$combo->name.': '.$message;
            }
        }

        return null;
    }

    public function validateRequestedCombos(Collection $combos, array $items): void
    {
        $requestedComboIds = collect($items)
            ->filter(fn (array $item) => (string) ($item['item_type'] ?? 'product') === 'combo')
            ->pluck('combo_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($requestedComboIds->count() !== $combos->count()) {
            throw new RuntimeException('Uno o más combos ya no existen en el menú.');
        }

        foreach ($requestedComboIds as $comboId) {
            $requestedQuantity = (int) collect($items)
                ->where('combo_id', $comboId)
                ->sum(fn (array $item) => (int) ($item['quantity'] ?? 0));

            $message = $this->comboAvailabilityMessage($combos->get($comboId), $requestedQuantity);

            if ($message) {
                throw new RuntimeException($message);
            }
        }
    }

    public function validateRequestedProducts(Collection $products, Collection $requestedQuantities): void
    {
        if ($products->count() !== $requestedQuantities->count()) {
            throw new RuntimeException('Uno o más productos ya no existen en el menú.');
        }

        foreach ($requestedQuantities as $productId => $quantity) {
            $message = $this->availabilityMessage($products->get((int) $productId), (int) $quantity);

            if ($message) {
                throw new RuntimeException($message);
            }
        }
    }

    public function decrementTrackedStock(Collection $products, Collection $requestedQuantities): void
    {
        foreach ($requestedQuantities as $productId => $quantity) {
            $product = $products->get((int) $productId);

            if (! $product || ! $product->usesStockTracking()) {
                continue;
            }

            $remaining = max(0, (int) $product->stock_quantity - (int) $quantity);

            $product->update([
                'stock_quantity' => $remaining,
            ]);
        }
    }
}