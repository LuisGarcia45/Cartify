<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderPromotion extends Model
{
    use HasFactory;

    public const MECHANIC_DISCOUNT = 'discount';
    public const MECHANIC_BUY_X_PAY_Y = 'buy_x_pay_y';

    public const SCOPE_ORDER = 'order';
    public const SCOPE_CATEGORY = 'category';
    public const SCOPE_PRODUCT = 'product';

    public const SCOPE_TYPES = [
        self::SCOPE_ORDER,
        self::SCOPE_CATEGORY,
        self::SCOPE_PRODUCT,
    ];

    public const SCOPE_LABELS = [
        self::SCOPE_ORDER => 'Toda la cuenta',
        self::SCOPE_CATEGORY => 'Solo una categoría',
        self::SCOPE_PRODUCT => 'Solo un producto',
    ];

    public const MECHANICS = [
        self::MECHANIC_DISCOUNT,
        self::MECHANIC_BUY_X_PAY_Y,
    ];

    public const MECHANIC_LABELS = [
        self::MECHANIC_DISCOUNT => 'Descuento simple',
        self::MECHANIC_BUY_X_PAY_Y => 'Lleva X, paga Y',
    ];

    protected $fillable = [
        'restaurant_id',
        'public_menu_promotion_id',
        'name',
        'is_active',
        'promotion_mechanic',
        'scope_type',
        'category_id',
        'product_id',
        'discount_type',
        'discount_value',
        'trigger_quantity',
        'charged_quantity',
        'minimum_order_subtotal',
        'start_time',
        'end_time',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'discount_value' => 'decimal:2',
        'trigger_quantity' => 'integer',
        'charged_quantity' => 'integer',
        'minimum_order_subtotal' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function publicPromotion(): BelongsTo
    {
        return $this->belongsTo(PublicMenuPromotion::class, 'public_menu_promotion_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(OrderDiscount::class);
    }

    public function getScopeLabelAttribute(): string
    {
        return self::SCOPE_LABELS[$this->scope_type] ?? ucfirst($this->scope_type);
    }

    public function getMechanicLabelAttribute(): string
    {
        return self::MECHANIC_LABELS[$this->promotion_mechanic] ?? ucfirst((string) $this->promotion_mechanic);
    }

    public function getApplicationSummaryAttribute(): string
    {
        if ($this->promotion_mechanic === self::MECHANIC_BUY_X_PAY_Y) {
            return 'Lleva '.$this->trigger_quantity.', paga '.$this->charged_quantity;
        }

        return $this->discount_type === OrderDiscount::TYPE_PERCENTAGE
            ? rtrim(rtrim(number_format((float) $this->discount_value, 2), '0'), '.').'%'
            : 'S/ '.number_format((float) $this->discount_value, 2);
    }

    public function isScheduledFor(CarbonInterface $moment): bool
    {
        if ($this->starts_at && $moment->lt($this->starts_at)) {
            return false;
        }

        if ($this->ends_at && $moment->gt($this->ends_at)) {
            return false;
        }

        if (! $this->start_time && ! $this->end_time) {
            return true;
        }

        $currentTime = $moment->format('H:i:s');
        $startTime = $this->start_time;
        $endTime = $this->end_time;

        if ($startTime && $endTime) {
            if ($startTime <= $endTime) {
                return $currentTime >= $startTime && $currentTime <= $endTime;
            }

            return $currentTime >= $startTime || $currentTime <= $endTime;
        }

        if ($startTime) {
            return $currentTime >= $startTime;
        }

        return $currentTime <= $endTime;
    }
}
