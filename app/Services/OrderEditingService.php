<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderActionLog;
use App\Models\OrderItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderEditingService
{
    public function __construct(
        private readonly ProductInventoryService $inventory,
        private readonly OrderPricingService $pricing,
    ) {
    }

    public function updateOrder(Order $order, array $requestedItems, ?string $notes = null, ?int $performedByUserId = null): void
    {
        if (! $order->isEditable()) {
            throw new RuntimeException('Solo se pueden editar pedidos pendientes, confirmados o en preparación.');
        }

        DB::transaction(function () use ($order, $requestedItems, $notes, $performedByUserId) {
            $order = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $order->loadMissing(['restaurant']);

            if (! $order->isEditable()) {
                throw new RuntimeException('Solo se pueden editar pedidos pendientes, confirmados o en preparación.');
            }

            $existingItems = $order->items()
                ->select(['id', 'order_id', 'product_id', 'combo_id', 'quantity', 'unit_price', 'subtotal', 'notes'])
                ->with(['product', 'combo.comboItems.product'])
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $normalizedItems = $this->normalizeRequestedItems($requestedItems);

            if ($normalizedItems->isEmpty()) {
                throw new RuntimeException('El pedido debe conservar al menos un producto. Si deseas quitarlo por completo, cancélalo.');
            }

            $this->assertValidExistingItems($existingItems, $normalizedItems);

            $requestedCombos = $this->inventory->restaurantCombosForItems($order->restaurant, $normalizedItems->all());
            $this->inventory->validateRequestedCombos($requestedCombos, $normalizedItems->all());

            $currentComboMap = $existingItems
                ->filter(fn (OrderItem $item) => (int) $item->combo_id > 0)
                ->mapWithKeys(fn (OrderItem $item) => [(int) $item->combo_id => $item->combo])
                ->filter();

            $currentQuantities = $this->inventory->requestedQuantities(
                $existingItems->map(fn (OrderItem $item) => [
                    'item_type' => $item->combo_id ? OrderItem::TYPE_COMBO : OrderItem::TYPE_PRODUCT,
                    'product_id' => $item->product_id,
                    'combo_id' => $item->combo_id,
                    'quantity' => $item->quantity,
                ])->values()->all(),
                $currentComboMap,
            );

            $requestedQuantities = $this->inventory->requestedQuantities($normalizedItems->all(), $requestedCombos);

            $productIds = $currentQuantities->keys()
                ->merge($requestedQuantities->keys())
                ->map(fn ($id) => (int) $id)
                ->filter(fn (int $id) => $id > 0)
                ->unique()
                ->values()
                ->all();

            $products = $productIds === []
                ? collect()
                : $order->restaurant->products()
                    ->select('products.*')
                    ->whereIn('products.id', $productIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

            $this->validateRequestedProducts($products, $normalizedItems, $requestedCombos);

            $deltas = collect($productIds)
                ->mapWithKeys(fn (int $productId) => [
                    $productId => (int) ($requestedQuantities->get($productId, 0) - $currentQuantities->get($productId, 0)),
                ]);

            $this->validatePositiveDeltas($products, $deltas);
            $this->syncItems($order, $existingItems, $normalizedItems, $products, $requestedCombos);
            $this->applyStockDeltas($products, $deltas);

            $order->update([
                'notes' => filled($notes) ? $notes : null,
            ]);

            $totalBefore = round((float) $order->fresh()->total, 2);

            $this->pricing->syncOrderTotals(
                $order->fresh(['restaurant', 'items.product', 'items.combo', 'allDiscounts.orderPromotion']),
                now()
            );

            $freshOrder = $order->fresh(['items']);
            $totalAfter = round((float) $freshOrder->total, 2);

            $addedItems   = [];
            $removedItems = [];
            $modifiedItems = [];

            foreach ($normalizedItems as $item) {
                if (! $item['order_item_id']) {
                    $addedItems[] = [
                        'item_type'  => $item['item_type'],
                        'product_id' => $item['product_id'] ?: null,
                        'combo_id'   => $item['combo_id'] ?: null,
                        'quantity'   => $item['quantity'],
                    ];
                }
            }

            foreach ($existingItems as $existingItem) {
                $requestedItem = $normalizedItems->firstWhere('order_item_id', $existingItem->id);
                if (! $requestedItem) {
                    $removedItems[] = [
                        'item_type'  => $existingItem->combo_id ? OrderItem::TYPE_COMBO : OrderItem::TYPE_PRODUCT,
                        'product_id' => $existingItem->product_id,
                        'combo_id'   => $existingItem->combo_id,
                        'quantity'   => $existingItem->quantity,
                    ];
                } elseif ((int) $requestedItem['quantity'] !== (int) $existingItem->quantity) {
                    $modifiedItems[] = [
                        'order_item_id' => $existingItem->id,
                        'from_quantity' => (int) $existingItem->quantity,
                        'to_quantity'   => (int) $requestedItem['quantity'],
                    ];
                }
            }

            $order->recordAction(OrderActionLog::ACTION_ORDER_EDITED, $performedByUserId, [
                'from_status' => $order->status,
                'to_status'   => $order->status,
                'meta'        => [
                    'total_before'   => $totalBefore,
                    'total_after'    => $totalAfter,
                    'line_count'     => $normalizedItems->count(),
                    'added_items'    => $addedItems,
                    'removed_items'  => $removedItems,
                    'modified_items' => $modifiedItems,
                    'notes_changed'  => ($order->notes ?? '') !== (filled($notes) ? $notes : ''),
                ],
            ]);
        });
    }

    private function normalizeRequestedItems(array $requestedItems): Collection
    {
        return collect($requestedItems)
            ->map(function (array $item) {
                $quantity = max(0, (int) ($item['quantity'] ?? 0));

                return [
                    'order_item_id' => isset($item['order_item_id']) && $item['order_item_id'] !== ''
                        ? (int) $item['order_item_id']
                        : null,
                    'line_key' => (string) ($item['line_key'] ?? ''),
                    'item_type' => (string) ($item['item_type'] ?? OrderItem::TYPE_PRODUCT),
                    'product_id' => (int) ($item['product_id'] ?? 0),
                    'combo_id' => (int) ($item['combo_id'] ?? 0),
                    'quantity' => $quantity,
                    'notes' => filled($item['notes'] ?? null) ? trim((string) $item['notes']) : null,
                ];
            })
            ->filter(fn (array $item) => $item['quantity'] > 0)
            ->values();
    }

    private function assertValidExistingItems(Collection $existingItems, Collection $normalizedItems): void
    {
        foreach ($normalizedItems as $item) {
            if (! $item['order_item_id']) {
                continue;
            }

            /** @var OrderItem|null $existingItem */
            $existingItem = $existingItems->get($item['order_item_id']);

            if (! $existingItem) {
                throw new RuntimeException('Uno de los productos del pedido ya no es válido para edición.');
            }

            $existingType = $existingItem->combo_id ? OrderItem::TYPE_COMBO : OrderItem::TYPE_PRODUCT;

            if ($existingType !== $item['item_type']) {
                throw new RuntimeException('No se puede reemplazar un elemento existente directamente. Quita la línea y agrega una nueva.');
            }

            if ($existingType === OrderItem::TYPE_COMBO && (int) $existingItem->combo_id !== (int) $item['combo_id']) {
                throw new RuntimeException('No se puede reemplazar un combo existente directamente. Quita la línea y agrega el nuevo combo.');
            }

            if ($existingType === OrderItem::TYPE_PRODUCT && (int) $existingItem->product_id !== (int) $item['product_id']) {
                throw new RuntimeException('No se puede reemplazar un producto existente directamente. Quita la línea y agrega el nuevo producto.');
            }
        }
    }

    private function validateRequestedProducts(Collection $products, Collection $normalizedItems, Collection $requestedCombos): void
    {
        $requestedProductIds = $normalizedItems
            ->filter(fn (array $item) => $item['item_type'] === OrderItem::TYPE_PRODUCT)
            ->pluck('product_id')
            ->unique();

        foreach ($requestedProductIds as $productId) {
            if (! $products->has($productId)) {
                throw new RuntimeException('Uno o más productos ya no pertenecen al restaurante.');
            }
        }

        foreach ($requestedCombos as $combo) {
            if ($combo->comboItems->isEmpty()) {
                throw new RuntimeException('Uno de los combos ya no tiene productos configurados.');
            }
        }
    }

    private function validatePositiveDeltas(Collection $products, Collection $deltas): void
    {
        foreach ($deltas as $productId => $delta) {
            if ($delta <= 0) {
                continue;
            }

            $message = $this->inventory->availabilityMessage($products->get((int) $productId), (int) $delta);

            if ($message) {
                throw new RuntimeException($message);
            }
        }
    }

    private function syncItems(Order $order, Collection $existingItems, Collection $normalizedItems, Collection $products, Collection $combos): void
    {
        $requestedExistingIds = $normalizedItems
            ->pluck('order_item_id')
            ->filter()
            ->map(fn (int $itemId) => (int) $itemId)
            ->all();

        foreach ($existingItems as $existingItem) {
            if (! in_array((int) $existingItem->id, $requestedExistingIds, true)) {
                $existingItem->delete();
            }
        }

        foreach ($normalizedItems as $item) {
            if ($item['order_item_id']) {
                /** @var OrderItem $existingItem */
                $existingItem = $existingItems->get($item['order_item_id']);
                $subtotal = round((float) $existingItem->unit_price * $item['quantity'], 2);

                $existingItem->update([
                    'quantity' => $item['quantity'],
                    'subtotal' => $subtotal,
                    'notes' => $item['notes'],
                ]);

                continue;
            }

            if ($item['item_type'] === OrderItem::TYPE_COMBO) {
                $combo = $combos->get($item['combo_id']);

                $existingItemForCombo = $existingItems->first(
                    fn (OrderItem $ei) => (int) $ei->combo_id === (int) $item['combo_id']
                );
                $unitPrice = $existingItemForCombo
                    ? (float) $existingItemForCombo->unit_price
                    : (float) $combo->price;

                $order->items()->create(OrderItem::creationAttributes([
                    'combo_id'   => $combo->id,
                    'item_type'  => OrderItem::TYPE_COMBO,
                    'item_name'  => $combo->name,
                    'quantity'   => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal'   => round($unitPrice * $item['quantity'], 2),
                    'notes'      => $item['notes'],
                ]));

                continue;
            }

            $product = $products->get($item['product_id']);

            $existingItemForProduct = $existingItems->first(
                fn (OrderItem $ei) => (int) $ei->product_id === (int) $item['product_id']
            );
            $unitPrice = $existingItemForProduct
                ? (float) $existingItemForProduct->unit_price
                : (float) $product->price;

            $order->items()->create(OrderItem::creationAttributes([
                'product_id' => $product->id,
                'item_type'  => OrderItem::TYPE_PRODUCT,
                'item_name'  => $product->name,
                'quantity'   => $item['quantity'],
                'unit_price' => $unitPrice,
                'subtotal'   => round($unitPrice * $item['quantity'], 2),
                'notes'      => $item['notes'],
            ]));
        }
    }

    private function applyStockDeltas(Collection $products, Collection $deltas): void
    {
        foreach ($deltas as $productId => $delta) {
            if ($delta === 0) {
                continue;
            }

            $product = $products->get((int) $productId);

            if (! $product || ! $product->usesStockTracking()) {
                continue;
            }

            $newStock = (int) $product->stock_quantity - (int) $delta;

            if ($newStock < 0) {
                throw new RuntimeException(
                    sprintf(
                        'Stock insuficiente para "%s": disponible %d, requerido %d adicional.',
                        $product->name,
                        (int) $product->stock_quantity,
                        (int) $delta
                    )
                );
            }

            $product->update(['stock_quantity' => $newStock]);
        }
    }
}