<?php

namespace App\Models;

use App\Events\RestaurantTablesUpdated;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Table extends Model
{
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_OCCUPIED = 'occupied';
    public const STATUS_RESERVED = 'reserved';

    public const STATUSES = [
        self::STATUS_AVAILABLE,
        self::STATUS_OCCUPIED,
        self::STATUS_RESERVED,
    ];

    protected $fillable = [
        'restaurant_id',
        'number',
        'qr_code',
        'status',
        'capacity'
    ];

    protected static function boot()
    {
        parent::boot();
        
        // Generar código QR único al crear
        static::creating(function ($table) {
            if (!$table->qr_code) {
                $table->qr_code = Str::uuid();
            }
        });

        static::updated(function ($table) {
            if ($table->wasChanged('status')) {
                event(new RestaurantTablesUpdated(
                    (int) $table->restaurant_id,
                    (int) $table->id,
                    (string) $table->status,
                ));
            }
        });
    }

    /**
     * Restaurante al que pertenece la mesa
     */
    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    /**
     * Todas las órdenes de esta mesa
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Orden activa actual de la mesa
     */
    public function currentOrder(): HasOne
    {
        return $this->hasOne(Order::class)
            ->active()
            ->latest();
    }

    /**
     * Verificar si la mesa está disponible
     */
    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }

    public function isReserved(): bool
    {
        return $this->status === self::STATUS_RESERVED;
    }

    public function hasActiveOrders(): bool
    {
        if ($this->relationLoaded('currentOrder')) {
            return $this->currentOrder !== null;
        }

        return $this->currentOrder()->exists();
    }

    public function canCreateOrder(): bool
    {
        return ! $this->hasActiveOrders();
    }

    public function orderCreationErrorMessage(): ?string
    {
        return $this->canCreateOrder()
            ? null
            : 'La mesa ya tiene una orden activa.';
    }

    public function ensureCanCreateOrder(): void
    {
        $message = $this->orderCreationErrorMessage();

        if ($message !== null) {
            throw new DomainException($message);
        }
    }

    public function canSetStatus(string $status): bool
    {
        if (! in_array($status, self::STATUSES, true)) {
            return false;
        }

        if (! $this->exists) {
            return $status === self::STATUS_AVAILABLE;
        }

        if ($this->hasActiveOrders()) {
            return $status === self::STATUS_OCCUPIED;
        }

        return true;
    }

    public function statusChangeErrorMessage(string $status): ?string
    {
        if (! in_array($status, self::STATUSES, true)) {
            return 'El estado de la mesa no es valido.';
        }

        if (! $this->exists) {
            return $status === self::STATUS_AVAILABLE
                ? null
                : 'Las mesas nuevas siempre se crean como disponibles.';
        }

        if ($this->hasActiveOrders() && $status !== self::STATUS_OCCUPIED) {
            return 'No se puede marcar una mesa con órdenes activas como disponible o reservada.';
        }

        return null;
    }

    public function ensureStatusCanBeSet(string $status): void
    {
        $message = $this->statusChangeErrorMessage($status);

        if ($message !== null) {
            throw new DomainException($message);
        }
    }

    public function updateManagementAttributes(array $attributes): void
    {
        if (array_key_exists('status', $attributes)) {
            $this->ensureStatusCanBeSet((string) $attributes['status']);
        }

        $this->update($attributes);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_AVAILABLE => 'Disponible',
            self::STATUS_RESERVED => 'Reservada',
            default => 'Ocupada',
        };
    }

    public function publicMenuUrl(): string
    {
        return route('menu.table', [
            'restaurant' => $this->restaurant->slug,
            'qr' => $this->qr_code,
        ]);
    }

    /**
     * Marcar mesa como ocupada
     */
    public function markAsOccupied(): void
    {
        $this->update(['status' => self::STATUS_OCCUPIED]);
    }

    /**
     * Marcar mesa como disponible
     */
    public function markAsAvailable(): void
    {
        $this->update(['status' => self::STATUS_AVAILABLE]);
    }
}