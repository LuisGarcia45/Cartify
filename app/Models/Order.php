<?php

namespace App\Models;

use App\Services\OrderPricingService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Order extends Model
{
    use HasFactory;
    private const STATUS_TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['preparing', 'cancelled'],
        'preparing' => ['ready', 'cancelled'],
        'ready' => ['delivered', 'cancelled'],
        'delivered' => ['paid', 'cancelled'],
        'paid' => [],
        'cancelled' => [],
    ];

    public const PAYMENT_METHODS = [
        'cash' => 'Efectivo',
        'card' => 'Tarjeta',
        'yape' => 'Yape',
        'plin' => 'Plin',
        'transfer' => 'Transferencia',
    ];

    public const ACTIVE_STATUSES = [
        'pending',
        'confirmed',
        'preparing',
        'ready',
        'delivered',
    ];

    public const EDITABLE_STATUSES = [
        'pending',
        'confirmed',
        'preparing',
    ];

    private const STATUS_META = [
        'pending' => [
            'label' => 'Pendiente',
            'icon' => '⏳',
            'badge_classes' => 'bg-[rgba(217,119,6,0.14)] text-amber-700',
        ],
        'confirmed' => [
            'label' => 'Confirmada',
            'icon' => '✓',
            'badge_classes' => 'bg-[rgba(29,99,201,0.14)] text-[color:var(--app-brand-deep)]',
        ],
        'preparing' => [
            'label' => 'Preparando',
            'icon' => '🔥',
            'badge_classes' => 'bg-[rgba(245,158,11,0.14)] text-amber-700',
        ],
        'ready' => [
            'label' => 'Lista',
            'icon' => '✅',
            'badge_classes' => 'bg-[rgba(35,132,95,0.14)] text-[color:var(--app-success)]',
        ],
        'delivered' => [
            'label' => 'Entregada',
            'icon' => '🍽️',
            'badge_classes' => 'bg-[rgba(15,124,120,0.14)] text-[color:var(--app-accent)]',
        ],
        'paid' => [
            'label' => 'Pagada',
            'icon' => '💰',
            'badge_classes' => 'bg-[rgba(97,117,138,0.14)] text-[color:var(--app-ink)]/80',
        ],
        'cancelled' => [
            'label' => 'Cancelada',
            'icon' => '❌',
            'badge_classes' => 'bg-[rgba(200,75,92,0.14)] text-[color:var(--app-danger)]',
        ],
    ];

    protected $fillable = [
        'restaurant_id',
        'table_id',
        'order_number',
        'status',
        'total',
        'subtotal_before_discounts',
        'discount_total',
        'notes',
        'confirmed_at',
        'paid_at',
        'payment_method',
        'collected_by_user_id',
        'automatic_pricing_locked_at',
        'automatic_pricing_locked_by_user_id',
        'automatic_pricing_lock_reason',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'subtotal_before_discounts' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'confirmed_at' => 'datetime',
        'paid_at' => 'datetime',
        'automatic_pricing_locked_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        
        // Generar número de orden al crear
        static::creating(function ($order) {
            if (!$order->order_number) {
                $order->order_number = static::generateOrderNumber($order->restaurant_id);
            }
        });
    }

    /**
     * Generar número de orden correlativo del día
     */
    public static function generateOrderNumber($restaurantId): string
    {
        if (DB::transactionLevel() > 0) {
            Restaurant::query()
                ->select('id')
                ->whereKey($restaurantId)
                ->lockForUpdate()
                ->first();
        }

        [$startUtc, $endUtc] = static::localDayBoundsUtc();

        $maxNumber = static::where('restaurant_id', $restaurantId)
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->pluck('order_number')
            ->map(function ($orderNumber): int {
                $normalized = trim((string) $orderNumber);

                if (! preg_match('/^#(\d+)$/', $normalized, $matches)) {
                    return 0;
                }

                return (int) $matches[1];
            })
            ->max() ?? 0;

        $number = $maxNumber + 1;
        
        return '#' . str_pad($number, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Restaurante al que pertenece
     */
    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    /**
     * Mesa asociada
     */
    public function table(): BelongsTo
    {
        return $this->belongsTo(Table::class);
    }

    public function collectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by_user_id');
    }

    public function automaticPricingLockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'automatic_pricing_locked_by_user_id');
    }

    /**
     * Items del pedido
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function actionLogs(): HasMany
    {
        return $this->hasMany(OrderActionLog::class)->latest();
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(OrderDiscount::class)->active();
    }

    public function allDiscounts(): HasMany
    {
        return $this->hasMany(OrderDiscount::class);
    }

    public static function statusMetaFor(string $status): array
    {
        return self::STATUS_META[$status] ?? [
            'label' => ucfirst($status),
            'icon' => '•',
            'badge_classes' => 'bg-gray-100 text-gray-700',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return static::statusMetaFor($this->status)['label'];
    }

    public function getStatusIconAttribute(): string
    {
        return static::statusMetaFor($this->status)['icon'];
    }

    public function getStatusBadgeClassesAttribute(): string
    {
        return static::statusMetaFor($this->status)['badge_classes'];
    }

    public function getStatusDisplayAttribute(): string
    {
        return $this->status_icon . ' ' . $this->status_label;
    }

    public function isEditable(): bool
    {
        return in_array($this->status, self::EDITABLE_STATUSES, true);
    }

    /**
     * Scope para órdenes pendientes
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope para órdenes activas (no pagadas ni canceladas)
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    /**
     * Scope para órdenes del día
     */
    public function scopeToday($query)
    {
        return $query->onLocalDay();
    }

    public function scopeOnLocalDay($query, string $column = 'created_at', $referenceDate = null)
    {
        [$startUtc, $endUtc] = static::localDayBoundsUtc($referenceDate);

        return $query->whereBetween($column, [$startUtc, $endUtc]);
    }

    public static function localDayBoundsUtc($referenceDate = null): array
    {
        $timezone = config('app.timezone');
        if ($referenceDate instanceof Carbon) {
            $reference = $referenceDate->copy();
        } elseif ($referenceDate === null) {
            $reference = Carbon::now($timezone);
        } else {
            $reference = Carbon::parse($referenceDate, $timezone);
        }

        $reference = $reference->timezone($timezone);

        return [
            $reference->copy()->startOfDay()->utc(),
            $reference->copy()->endOfDay()->utc(),
        ];
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        return in_array($targetStatus, self::STATUS_TRANSITIONS[$this->status] ?? [], true);
    }

    public function transitionErrorMessage(string $targetStatus): string
    {
        if ($targetStatus === 'cancelled') {
            return 'Esta orden ya no se puede cancelar.';
        }

        $currentLabel = static::statusMetaFor($this->status)['label'] ?? ucfirst($this->status);
        $targetLabel = static::statusMetaFor($targetStatus)['label'] ?? ucfirst($targetStatus);

        return 'No se puede cambiar de '.$currentLabel.' a '.$targetLabel.'.';
    }

    public function safeTransitionTo(string $targetStatus, ?int $performedByUserId = null): void
    {
        if ($targetStatus === 'paid') {
            throw new \InvalidArgumentException('Registra el cobro desde Cobros para exigir entrega y metodo de pago.');
        }

        DB::transaction(function () use ($targetStatus, $performedByUserId): void {
            $locked = static::whereKey($this->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canTransitionTo($targetStatus)) {
                throw new \DomainException($locked->transitionErrorMessage($targetStatus));
            }

            $fromStatus = (string) $locked->status;

            match ($targetStatus) {
                'confirmed' => $locked->applyConfirmedTransition(),
                'preparing' => $locked->applySimpleStatusTransition('preparing'),
                'ready'     => $locked->applySimpleStatusTransition('ready'),
                'delivered' => $locked->applySimpleStatusTransition('delivered'),
                'cancelled' => $locked->applyCancellationTransition(),
                default     => throw new \InvalidArgumentException('Estado no valido.'),
            };

            $locked->recordAction(OrderActionLog::ACTION_STATUS_CHANGED, $performedByUserId, [
                'from_status' => $fromStatus,
                'to_status'   => $targetStatus,
            ]);

            $this->status = $locked->status;
        });
    }

    public function transitionTo(string $targetStatus, ?int $performedByUserId = null): void
    {
        if ($targetStatus === 'paid') {
            throw new \InvalidArgumentException('Registra el cobro desde Cobros para exigir entrega y metodo de pago.');
        }

        if (! $this->canTransitionTo($targetStatus)) {
            throw new \DomainException($this->transitionErrorMessage($targetStatus));
        }

        $fromStatus = (string) $this->status;

        match ($targetStatus) {
            'confirmed' => $this->applyConfirmedTransition(),
            'preparing' => $this->applySimpleStatusTransition('preparing'),
            'ready' => $this->applySimpleStatusTransition('ready'),
            'delivered' => $this->applySimpleStatusTransition('delivered'),
            'cancelled' => $this->applyCancellationTransition(),
            default => throw new \InvalidArgumentException('Estado no valido.'),
        };

        $this->recordAction(OrderActionLog::ACTION_STATUS_CHANGED, $performedByUserId, [
            'from_status' => $fromStatus,
            'to_status' => $targetStatus,
        ]);
    }

    /**
     * Confirmar orden
     */
    public function confirm(?int $performedByUserId = null): void
    {
        $this->transitionTo('confirmed', $performedByUserId);
    }

    /**
     * Marcar como en preparación
     */
    public function markAsPreparing(?int $performedByUserId = null): void
    {
        $this->transitionTo('preparing', $performedByUserId);
    }

    /**
     * Marcar como listo
     */
    public function markAsReady(?int $performedByUserId = null): void
    {
        $this->transitionTo('ready', $performedByUserId);
    }

    /**
     * Marcar como entregado
     */
    public function markAsDelivered(?int $performedByUserId = null): void
    {
        $this->transitionTo('delivered', $performedByUserId);
    }

    public function canBeMarkedAsPaid(): bool
    {
        return $this->status === 'delivered';
    }

    public function paymentCollectionErrorMessage(): ?string
    {
        if ($this->status === 'paid') {
            return 'La cuenta ya estaba marcada como pagada.';
        }

        if (! $this->canBeMarkedAsPaid()) {
            return 'Solo se pueden cobrar órdenes que ya fueron entregadas.';
        }

        return null;
    }

    /**
     * Marcar como pagado
     */
    public function markAsPaid(?int $collectedByUserId = null, ?string $paymentMethod = null): void
    {
        if ($this->status === 'paid') {
            throw new \DomainException('La cuenta ya estaba marcada como pagada.');
        }

        if (! $this->canBeMarkedAsPaid()) {
            throw new \DomainException('Solo se pueden cobrar órdenes que ya fueron entregadas.');
        }

        if ($paymentMethod === null) {
            throw new \InvalidArgumentException('Se requiere un método de pago para cerrar la cuenta.');
        }

        $fromStatus = (string) $this->status;

        DB::transaction(function () use ($collectedByUserId, $paymentMethod, $fromStatus): void {
            $this->update([
                'status'               => 'paid',
                'paid_at'              => now(),
                'payment_method'       => $paymentMethod,
                'collected_by_user_id' => $collectedByUserId,
            ]);

            $this->recordAction(OrderActionLog::ACTION_PAYMENT_COLLECTED, $collectedByUserId, [
                'from_status' => $fromStatus,
                'to_status'   => 'paid',
                'meta'        => ['payment_method' => $paymentMethod],
            ]);

            $this->releaseTableIfNoOtherActiveOrders();
        });
    }

    /**
     * Cancelar orden
     */
    public function cancel(?int $performedByUserId = null): void
    {
        $this->transitionTo('cancelled', $performedByUserId);
    }

    private function applyConfirmedTransition(): void
    {
        $this->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
    }

    private function applySimpleStatusTransition(string $targetStatus): void
    {
        $this->update(['status' => $targetStatus]);
    }

    private function applyCancellationTransition(): void
    {
        $this->update(['status' => 'cancelled']);

        $this->releaseTableIfNoOtherActiveOrders();
    }

    private function releaseTableIfNoOtherActiveOrders(): void
    {
        $table = $this->table()->first();
        if ($table) {
            $orderId = $this->id;
            
            $hasOtherActiveOrders = $table
                ->orders()
                ->active()
                ->where('id', '<>', $orderId)
                ->exists();
            
            if (!$hasOtherActiveOrders) {
                $table->markAsAvailable();
            }
        }
    }

    /**
     * Calcular total de la orden
     */
    public function calculateTotal(): void
    {
        app(OrderPricingService::class)->syncOrderTotals($this->fresh(['restaurant', 'items.product', 'items.combo', 'allDiscounts.orderPromotion']));
    }

    public function getHasDiscountsAttribute(): bool
    {
        if ($this->relationLoaded('discounts')) {
            return $this->discounts->isNotEmpty();
        }

        return $this->discounts()->exists();
    }

    public function getPaymentMethodLabelAttribute(): ?string
    {
        return $this->payment_method ? (self::PAYMENT_METHODS[$this->payment_method] ?? ucfirst($this->payment_method)) : null;
    }

    public function hasAutomaticPricingLock(): bool
    {
        return $this->automatic_pricing_locked_at !== null;
    }

    public function lockAutomaticPricing(?int $userId, string $reason): void
    {
        if ($this->hasAutomaticPricingLock()) {
            return;
        }

        $this->forceFill([
            'automatic_pricing_locked_at' => now(),
            'automatic_pricing_locked_by_user_id' => $userId,
            'automatic_pricing_lock_reason' => trim($reason),
        ])->save();
    }

    public function recordAction(string $action, ?int $userId = null, array $attributes = []): void
    {
        $this->actionLogs()->create([
            'restaurant_id' => $this->restaurant_id,
            'user_id' => $userId,
            'action' => $action,
            'from_status' => $attributes['from_status'] ?? null,
            'to_status' => $attributes['to_status'] ?? null,
            'meta' => $attributes['meta'] ?? null,
        ]);
    }
}