<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderActionLog;
use App\Models\OrderDiscount;
use App\Models\OrderPromotion;
use App\Models\Restaurant;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderPricingService
{
    public function summarizeItems(iterable $items): float
    {
        return round(collect($items)->sum(function ($item) {
            $quantity = (int) data_get($item, 'quantity', 0);
            $unitPrice = (float) data_get($item, 'unit_price', 0);

            return $quantity * $unitPrice;
        }), 2);
    }

    public function normalizeManualDiscount(?array $discount, ?int $appliedByUserId = null): ?array
    {
        if (! is_array($discount)) {
            return null;
        }

        $type = (string) ($discount['type'] ?? '');
        $rawValue = $discount['value'] ?? null;
        $value = is_numeric($rawValue) ? round((float) $rawValue, 2) : 0.0;

        if (! in_array($type, OrderDiscount::TYPES, true) || $value <= 0) {
            return null;
        }

        $name = trim((string) ($discount['name'] ?? ''));
        $reason = trim((string) ($discount['reason'] ?? ''));

        return [
            'name' => $name !== '' ? $name : 'Descuento manual',
            'type' => $type,
            'value' => $value,
            'reason' => $reason !== '' ? $reason : null,
            'applied_by_user_id' => $appliedByUserId,
            'is_automatic' => false,
            'meta' => null,
        ];
    }

    public function summarize(float $subtotal, array $discounts = []): array
    {
        $normalizedSubtotal = round(max(0, $subtotal), 2);
        $normalizedDiscounts = [];
        $discountTotal = 0.0;

        foreach ($discounts as $discount) {
            $amount = $this->resolveDiscountAmount($discount, $normalizedSubtotal);

            if ($amount <= 0) {
                continue;
            }

            $discountTotal += $amount;
            $normalizedDiscounts[] = [
                'discount_id' => $discount['discount_id'] ?? null,
                'order_promotion_id' => $discount['order_promotion_id'] ?? null,
                'name' => (string) $discount['name'],
                'type' => (string) $discount['type'],
                'value' => round((float) $discount['value'], 2),
                'amount' => $amount,
                'reason' => $discount['reason'] ?? null,
                'applied_by_user_id' => $discount['applied_by_user_id'] ?? null,
                'is_automatic' => (bool) ($discount['is_automatic'] ?? false),
                'meta' => $discount['meta'] ?? null,
            ];
        }

        $discountTotal = round(min($normalizedSubtotal, $discountTotal), 2);

        return [
            'subtotal' => $normalizedSubtotal,
            'discount_total' => $discountTotal,
            'total' => round(max(0, $normalizedSubtotal - $discountTotal), 2),
            'discounts' => $normalizedDiscounts,
        ];
    }

    public function summarizeForRestaurant(Restaurant $restaurant, iterable $items, ?array $manualDiscount = null, ?CarbonInterface $moment = null): array
    {
        $subtotal = $this->summarizeItems($items);
        $automaticDiscounts = $this->resolveAutomaticDiscounts($restaurant, $items, $subtotal, $moment);
        $discounts = $automaticDiscounts;

        if ($manualDiscount) {
            $discounts[] = $manualDiscount;
        }

        return $this->summarize($subtotal, $discounts);
    }

    public function summarizeOrder(Order $order): array
    {
        $order->loadMissing(['restaurant', 'items.product', 'items.combo', 'allDiscounts.orderPromotion']);

        $subtotal = round((float) $order->items->sum('subtotal'), 2);
        $discounts = $order->allDiscounts
            ->filter(fn (OrderDiscount $discount) => ! $discount->isRevoked())
            ->map(fn (OrderDiscount $discount) => [
                'discount_id' => $discount->id,
                'order_promotion_id' => $discount->order_promotion_id,
                'name' => $discount->name,
                'type' => $discount->type,
                'value' => (float) $discount->value,
                'reason' => $discount->reason,
                'applied_by_user_id' => $discount->applied_by_user_id,
                'is_automatic' => (bool) $discount->is_automatic,
                'meta' => $discount->meta,
            ])
            ->all();

        return $this->summarize($subtotal, $discounts);
    }

    public function syncOrderTotals(Order $order, ?\Carbon\CarbonInterface $pricingMoment = null): void
    {
        $order->loadMissing(['restaurant', 'items.product', 'items.combo', 'allDiscounts.orderPromotion']);

        $subtotal = round((float) $order->items->sum('subtotal'), 2);

        $activeManualDiscounts = $order->allDiscounts
            ->filter(fn (OrderDiscount $discount) => ! $discount->isRevoked() && ! $discount->is_automatic)
            ->map(fn (OrderDiscount $discount) => [
                'discount_id' => $discount->id,
                'name' => $discount->name,
                'type' => $discount->type,
                'value' => (float) $discount->value,
                'reason' => $discount->reason,
                'applied_by_user_id' => $discount->applied_by_user_id,
                'is_automatic' => false,
                'meta' => $discount->meta,
            ])
            ->values()
            ->all();

        $revokedAutomaticPromotionIds = $order->allDiscounts
            ->filter(fn (OrderDiscount $discount) => $discount->is_automatic && $discount->isRevoked() && $discount->order_promotion_id)
            ->pluck('order_promotion_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $automaticDiscounts = $order->hasAutomaticPricingLock()
            ? []
            : $this->resolveAutomaticDiscounts(
                $order->restaurant,
                $order->items,
                $subtotal,
                $pricingMoment ?? $order->created_at ?? now(),
                $revokedAutomaticPromotionIds,
            );

        $pricing = $this->summarize($subtotal, [...$activeManualDiscounts, ...$automaticDiscounts]);

        // Construir mapa de nuevos descuentos automáticos con amounts calculados, keyed by order_promotion_id
        $newAutomaticByPromotionId = collect($automaticDiscounts)
            ->mapWithKeys(function (array $discount) use ($pricing) {
                $summary = collect($pricing['discounts'])->first(
                    fn (array $d) => ! $d['discount_id']
                        && (int) ($d['order_promotion_id'] ?? 0) === (int) ($discount['order_promotion_id'] ?? 0)
                        && (string) $d['name'] === (string) $discount['name']
                );

                return [
                    (int) $discount['order_promotion_id'] => [
                        ...$discount,
                        'amount' => round((float) ($summary['amount'] ?? 0), 2),
                    ],
                ];
            });

        // Descuentos automáticos activos existentes en DB, keyed by order_promotion_id
        $existingActiveAutomatic = $order->allDiscounts
            ->filter(fn (OrderDiscount $d) => $d->is_automatic && ! $d->isRevoked())
            ->keyBy(fn (OrderDiscount $d) => (int) $d->order_promotion_id);

        // Eliminar solo los que ya no aplican
        $stalePromotionIds = $existingActiveAutomatic->keys()
            ->diff($newAutomaticByPromotionId->keys())
            ->values()
            ->all();

        if (! empty($stalePromotionIds)) {
            $order->allDiscounts()
                ->where('is_automatic', true)
                ->whereNull('revoked_at')
                ->whereIn('order_promotion_id', $stalePromotionIds)
                ->delete();
        }

        // Actualizar existentes o crear nuevos — preservando IDs
        foreach ($newAutomaticByPromotionId as $promotionId => $discountData) {
            if ($existingActiveAutomatic->has($promotionId)) {
                $existingActiveAutomatic->get($promotionId)->update([
                    'amount' => $discountData['amount'],
                    'value'  => $discountData['value'],
                    'name'   => $discountData['name'],
                    'type'   => $discountData['type'],
                ]);
            } else {
                $order->allDiscounts()->create($discountData);
            }
        }

        foreach ($pricing['discounts'] as $summaryDiscount) {
            if ($summaryDiscount['discount_id']) {
                $order->allDiscounts()->whereKey($summaryDiscount['discount_id'])->update([
                    'amount' => $summaryDiscount['amount'],
                ]);
            }
        }

        $order->update([
            'subtotal_before_discounts' => $pricing['subtotal'],
            'discount_total' => $pricing['discount_total'],
            'total' => $pricing['total'],
        ]);
    }

    public function applyManualDiscount(Order $order, array $discount, int $userId): OrderDiscount
    {
        $payload = $this->normalizeManualDiscount($discount, $userId);

        if (! $payload) {
            throw new InvalidArgumentException('Descuento manual no válido.');
        }

        $created = $order->allDiscounts()->create($payload);
        $this->syncOrderTotals($order->fresh(['restaurant', 'items.product', 'items.combo', 'allDiscounts.orderPromotion']));

        $order->recordAction(OrderActionLog::ACTION_DISCOUNT_APPLIED, $userId, [
            'from_status' => $order->status,
            'to_status' => $order->fresh()->status,
            'meta' => [
                'discount_name' => $created->name,
                'discount_type' => $created->type,
                'discount_value' => (float) $created->value,
                'reason' => $created->reason,
            ],
        ]);

        return $created;
    }

    private function resolveDiscountAmount(array $discount, float $normalizedSubtotal): float
    {
        if (data_get($discount, 'meta.mechanic') === OrderPromotion::MECHANIC_BUY_X_PAY_Y) {
            return round(min($normalizedSubtotal, (float) data_get($discount, 'meta.precomputed_amount', 0)), 2);
        }

        $discountBaseSubtotal = round((float) data_get($discount, 'meta.eligible_subtotal', $normalizedSubtotal), 2);
        $type = (string) $discount['type'];
        $value = (float) $discount['value'];

        if (
            $type === OrderDiscount::TYPE_FIXED
            && data_get($discount, 'meta.scope_type') === OrderPromotion::SCOPE_PRODUCT
            && (int) data_get($discount, 'meta.eligible_quantity', 0) > 0
        ) {
            $eligibleQuantity = (int) data_get($discount, 'meta.eligible_quantity', 0);
            return round(min($discountBaseSubtotal, $eligibleQuantity * round(max(0, $value), 2)), 2);
        }

        return $this->calculateDiscountAmount($discountBaseSubtotal, $type, $value);
    }

    public function revokeDiscount(Order $order, OrderDiscount $discount, string $reason, int $userId): void
    {
        $normalizedReason = trim($reason);

        DB::transaction(function () use ($order, $discount, $normalizedReason, $userId): void {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder) {
                return;
            }

            $lockedDiscount = OrderDiscount::query()
                ->whereKey($discount->id)
                ->where('order_id', $lockedOrder->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedDiscount || $lockedDiscount->isRevoked()) {
                return;
            }

            $lockedDiscount->update([
                'revoked_at' => now(),
                'revoked_by_user_id' => $userId,
                'revocation_reason' => $normalizedReason,
            ]);

            $lockedOrder->recordAction(OrderActionLog::ACTION_DISCOUNT_REVOKED, $userId, [
                'from_status' => $lockedOrder->status,
                'to_status' => $lockedOrder->status,
                'meta' => [
                    'discount_name' => $lockedDiscount->name,
                    'reason' => $normalizedReason,
                ],
            ]);

            if ($lockedDiscount->is_automatic) {
                $lockedOrder->lockAutomaticPricing($userId, $normalizedReason);
            }

            $this->syncOrderTotals($lockedOrder->fresh(['restaurant', 'items.product', 'items.combo', 'allDiscounts.orderPromotion']));
        });
    }

    public function calculateDiscountAmount(float $subtotal, string $type, float $value): float
    {
        $normalizedSubtotal = round(max(0, $subtotal), 2);
        $normalizedValue = round(max(0, $value), 2);

        return match ($type) {
            OrderDiscount::TYPE_PERCENTAGE => round(min($normalizedSubtotal, $normalizedSubtotal * ($normalizedValue / 100)), 2),
            OrderDiscount::TYPE_FIXED => round(min($normalizedSubtotal, $normalizedValue), 2),
            default => throw new InvalidArgumentException('Tipo de descuento no soportado.'),
        };
    }

    private function resolveAutomaticDiscounts(
        Restaurant $restaurant,
        iterable $items,
        float $subtotal,
        ?CarbonInterface $moment = null,
        array $excludedPromotionIds = [],
    ): array {
        $referenceMoment = $moment ?? now();
        $collection = collect($items);
        $directProductItems = $this->directProductItems($collection);

        if ($collection->isEmpty()) {
            return [];
        }

        $productIds = $directProductItems
            ->pluck('product_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $productsById = $restaurant->products()
            ->select(['products.id', 'products.category_id'])
            ->whereIn('products.id', $productIds)
            ->get()
            ->keyBy('id');

        return $restaurant->orderPromotions()
            ->with('publicPromotion:id,title,is_active')
            ->where('is_active', true)
            ->get()
            ->reject(fn (OrderPromotion $promotion) => in_array((int) $promotion->id, $excludedPromotionIds, true))
            ->filter(fn (OrderPromotion $promotion) => $promotion->isScheduledFor($referenceMoment))
            ->map(function (OrderPromotion $promotion) use ($collection, $directProductItems, $productsById, $subtotal) {
                $eligibleSubtotal = $this->eligibleSubtotal($promotion, $collection, $directProductItems, $productsById, $subtotal);
                $eligibleQuantity = $this->eligibleQuantity($promotion, $directProductItems, $productsById);

                if ($eligibleSubtotal <= 0 || $eligibleSubtotal < (float) $promotion->minimum_order_subtotal) {
                    return null;
                }

                $precomputedAmount = $this->resolveAutomaticPromotionAmount($promotion, $eligibleSubtotal, $eligibleQuantity);

                if ($precomputedAmount <= 0) {
                    return null;
                }

                return [
                    'order_promotion_id' => $promotion->id,
                    'name' => $promotion->name,
                    'type' => $promotion->discount_type,
                    'value' => (float) $promotion->discount_value,
                    'reason' => $promotion->publicPromotion?->title,
                    'applied_by_user_id' => null,
                    'is_automatic' => true,
                    'meta' => [
                        'mechanic' => $promotion->promotion_mechanic,
                        'scope_type' => $promotion->scope_type,
                        'eligible_subtotal' => round($eligibleSubtotal, 2),
                        'eligible_quantity' => $eligibleQuantity,
                        'product_id' => $promotion->product_id,
                        'public_menu_promotion_id' => $promotion->public_menu_promotion_id,
                        'trigger_quantity' => $promotion->trigger_quantity,
                        'charged_quantity' => $promotion->charged_quantity,
                        'precomputed_amount' => round($precomputedAmount, 2),
                    ],
                ];
            })
            ->filter()
            ->values()
            ->pipe(fn (Collection $discounts) => $this->selectWinningAutomaticDiscounts($discounts, $subtotal))
            ->all();
    }

    private function resolveAutomaticPromotionAmount(OrderPromotion $promotion, float $eligibleSubtotal, int $eligibleQuantity): float
    {
        if ($promotion->promotion_mechanic === OrderPromotion::MECHANIC_BUY_X_PAY_Y) {
            return $this->calculateBuyXPayYAmount($promotion, $eligibleSubtotal, $eligibleQuantity);
        }

        return $this->calculateDiscountAmount($eligibleSubtotal, (string) $promotion->discount_type, (float) $promotion->discount_value);
    }

    private function calculateBuyXPayYAmount(OrderPromotion $promotion, float $eligibleSubtotal, int $eligibleQuantity): float
    {
        if ($promotion->scope_type !== OrderPromotion::SCOPE_PRODUCT) {
            return 0.0;
        }

        $triggerQuantity = max(0, (int) $promotion->trigger_quantity);
        $chargedQuantity = max(0, (int) $promotion->charged_quantity);

        if ($triggerQuantity < 2 || $chargedQuantity < 1 || $chargedQuantity >= $triggerQuantity || $eligibleQuantity < $triggerQuantity) {
            return 0.0;
        }

        $freeUnits = intdiv($eligibleQuantity, $triggerQuantity) * ($triggerQuantity - $chargedQuantity);

        if ($freeUnits <= 0) {
            return 0.0;
        }

        $unitPrice = round($eligibleSubtotal / max($eligibleQuantity, 1), 2);

        return round(min($eligibleSubtotal, $unitPrice * $freeUnits), 2);
    }

    private function eligibleSubtotal(OrderPromotion $promotion, Collection $items, Collection $directProductItems, Collection $productsById, float $subtotal): float
    {
        if ($promotion->scope_type === OrderPromotion::SCOPE_ORDER) {
            return round($subtotal, 2);
        }

        if ($promotion->scope_type === OrderPromotion::SCOPE_CATEGORY && $promotion->category_id) {
            return round($directProductItems->sum(function ($item) use ($promotion, $productsById) {
                $product = $productsById->get((int) data_get($item, 'product_id'));

                if (! $product || (int) $product->category_id !== (int) $promotion->category_id) {
                    return 0;
                }

                $existingSubtotal = data_get($item, 'subtotal');

                if ($existingSubtotal !== null) {
                    return (float) $existingSubtotal;
                }

                return (int) data_get($item, 'quantity', 0) * (float) data_get($item, 'unit_price', 0);
            }), 2);
        }

        if ($promotion->scope_type === OrderPromotion::SCOPE_PRODUCT && $promotion->product_id) {
            return round($directProductItems->sum(function ($item) use ($promotion) {
                if ((int) data_get($item, 'product_id') !== (int) $promotion->product_id) {
                    return 0;
                }

                $existingSubtotal = data_get($item, 'subtotal');

                if ($existingSubtotal !== null) {
                    return (float) $existingSubtotal;
                }

                return (int) data_get($item, 'quantity', 0) * (float) data_get($item, 'unit_price', 0);
            }), 2);
        }

        return 0.0;
    }

    private function eligibleQuantity(OrderPromotion $promotion, Collection $directProductItems, Collection $productsById): int
    {
        if ($promotion->scope_type === OrderPromotion::SCOPE_PRODUCT && $promotion->product_id) {
            return (int) $directProductItems->sum(function ($item) use ($promotion) {
                if ((int) data_get($item, 'product_id') !== (int) $promotion->product_id) {
                    return 0;
                }

                return (int) data_get($item, 'quantity', 0);
            });
        }

        if ($promotion->scope_type === OrderPromotion::SCOPE_CATEGORY && $promotion->category_id) {
            return (int) $directProductItems->sum(function ($item) use ($promotion, $productsById) {
                $product = $productsById->get((int) data_get($item, 'product_id'));

                if (! $product || (int) $product->category_id !== (int) $promotion->category_id) {
                    return 0;
                }

                return (int) data_get($item, 'quantity', 0);
            });
        }

        return 0;
    }

    private function directProductItems(Collection $items): Collection
    {
        // Bundled combo lines keep their own pricing and do not participate in product/category scoped promotions.
        return $items->filter(fn ($item) => (int) data_get($item, 'product_id', 0) > 0)->values();
    }

    private function selectWinningAutomaticDiscounts(Collection $discounts, float $subtotal): Collection
    {
        if ($discounts->isEmpty()) {
            return collect();
        }

        $winner = $discounts->reduce(function (?array $winner, array $candidate) use ($subtotal) {
            if ($winner === null) {
                return $candidate;
            }

            $winnerAmount = $this->resolveDiscountAmount($winner, $subtotal);
            $candidateAmount = $this->resolveDiscountAmount($candidate, $subtotal);

            if ($candidateAmount > $winnerAmount) {
                return $candidate;
            }

            if ($candidateAmount < $winnerAmount) {
                return $winner;
            }

            $winnerPriority = $this->automaticScopePriority((string) data_get($winner, 'meta.scope_type', ''));
            $candidatePriority = $this->automaticScopePriority((string) data_get($candidate, 'meta.scope_type', ''));

            if ($candidatePriority > $winnerPriority) {
                return $candidate;
            }

            if ($candidatePriority < $winnerPriority) {
                return $winner;
            }

            return (int) ($candidate['order_promotion_id'] ?? PHP_INT_MAX) < (int) ($winner['order_promotion_id'] ?? PHP_INT_MAX)
                ? $candidate
                : $winner;
        });

        return $winner ? collect([$winner]) : collect();
    }

    private function automaticScopePriority(string $scopeType): int
    {
        return match ($scopeType) {
            OrderPromotion::SCOPE_PRODUCT => 3,
            OrderPromotion::SCOPE_CATEGORY => 2,
            OrderPromotion::SCOPE_ORDER => 1,
            default => 0,
        };
    }
}
