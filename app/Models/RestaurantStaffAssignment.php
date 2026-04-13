<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantStaffAssignment extends Model
{
    use HasFactory;

    public const ROLE_OWNER = 'owner';
    public const ROLE_MANAGER = 'manager';
    public const ROLE_WAITER = 'waiter';
    public const ROLE_CASHIER = 'cashier';
    public const ROLE_KITCHEN = 'kitchen';

    protected $fillable = [
        'restaurant_id',
        'user_id',
        'role',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function roleOptions(): array
    {
        return collect(self::roleDefinitions())
            ->reject(fn (array $definition, string $role) => $role === self::ROLE_OWNER)
            ->mapWithKeys(fn (array $definition, string $role) => [$role => $definition['label']])
            ->all();
    }

    public static function roleDefinitions(): array
    {
        return [
            self::ROLE_OWNER => [
                'label' => 'Propietario',
                'summary' => 'Acceso completo a la configuración, operación y datos de la sucursal.',
            ],
            self::ROLE_MANAGER => [
                'label' => 'Gerente',
                'summary' => 'Administra la operación completa de una sucursal, por debajo del propietario.',
            ],
            self::ROLE_WAITER => [
                'label' => 'Mesero',
                'summary' => 'Puede operar mesas y tomar pedidos desde el panel de mesero.',
            ],
            self::ROLE_CASHIER => [
                'label' => 'Cajero',
                'summary' => 'Puede gestionar cobros y emitir comprobantes de la sucursal asignada.',
            ],
            self::ROLE_KITCHEN => [
                'label' => 'Cocina',
                'summary' => 'Puede revisar pedidos y avanzar estados operativos de preparación.',
            ],
        ];
    }

    public static function roleLabel(?string $role): string
    {
        return self::roleDefinitions()[$role]['label'] ?? 'Sin rol';
    }

    public static function roleSummary(?string $role): string
    {
        return self::roleDefinitions()[$role]['summary'] ?? 'Sin acceso asignado.';
    }
}