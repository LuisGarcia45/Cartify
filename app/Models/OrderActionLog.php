<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderActionLog extends Model
{
    use HasFactory;

    public const ACTION_STATUS_CHANGED = 'status_changed';
    public const ACTION_PAYMENT_COLLECTED = 'payment_collected';
    public const ACTION_ORDER_EDITED = 'order_edited';
    public const ACTION_DISCOUNT_APPLIED = 'discount_applied';
    public const ACTION_DISCOUNT_REVOKED = 'discount_revoked';

    protected $fillable = [
        'restaurant_id',
        'order_id',
        'user_id',
        'action',
        'from_status',
        'to_status',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function description(): string
    {
        return match ($this->action) {
            self::ACTION_STATUS_CHANGED => $this->statusDescription(),
            self::ACTION_PAYMENT_COLLECTED => $this->paymentDescription(),
            self::ACTION_ORDER_EDITED => 'Edito el pedido y recalculo su contenido.',
            self::ACTION_DISCOUNT_APPLIED => $this->discountAppliedDescription(),
            self::ACTION_DISCOUNT_REVOKED => $this->discountRevokedDescription(),
            default => 'Registro operativo actualizado.',
        };
    }

    private function statusDescription(): string
    {
        $fromLabel = Order::statusMetaFor((string) $this->from_status)['label'] ?? ucfirst((string) $this->from_status);
        $toLabel = Order::statusMetaFor((string) $this->to_status)['label'] ?? ucfirst((string) $this->to_status);

        return 'Cambio el estado de '.$fromLabel.' a '.$toLabel.'.';
    }

    private function paymentDescription(): string
    {
        $paymentMethod = (string) data_get($this->meta, 'payment_method');
        $paymentLabel = Order::PAYMENT_METHODS[$paymentMethod] ?? 'Metodo no registrado';

        return 'Registro el cobro y cerro la cuenta por '.$paymentLabel.'.';
    }

    private function discountAppliedDescription(): string
    {
        $name = (string) data_get($this->meta, 'discount_name', 'Descuento manual');

        return 'Aplico el descuento '.$name.'.';
    }

    private function discountRevokedDescription(): string
    {
        $name = (string) data_get($this->meta, 'discount_name', 'Descuento');

        return 'Revoco el descuento '.$name.'.';
    }
}