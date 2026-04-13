<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    public const ACCESS_LEVEL_SYSTEM_ADMIN = 'system_admin';
    public const ACCESS_LEVEL_CORE = 'core';
    public const ACCESS_LEVEL_BASIC = 'basic';
    public const ACCESS_LEVEL_PROFESSIONAL = 'professional';
    public const ACCESS_LEVEL_COMPLETE = 'complete';
    public const ACCESS_LEVEL_MULTI_RESTAURANT_OWNER = self::ACCESS_LEVEL_COMPLETE;
    public const ACCESS_LEVEL_RESTAURANT_OWNER = self::ACCESS_LEVEL_PROFESSIONAL;

    public const FEATURE_DIGITAL_MENU = 'digital_menu';
    public const FEATURE_TABLE_MANAGEMENT = 'table_management';
    public const FEATURE_WAITER_PANEL = 'waiter_panel';
    public const FEATURE_ORDER_MANAGEMENT = 'order_management';
    public const FEATURE_SELF_ORDERING = 'self_ordering';
    public const FEATURE_TABLE_QR = 'table_qr';
    public const FEATURE_ADVANCED_REPORTS = 'advanced_reports';
    public const FEATURE_MULTI_BRANCH = 'multi_branch';

    private const LEGACY_ACCESS_LEVEL_MULTI_RESTAURANT_OWNER = 'multi_restaurant_owner';
    private const LEGACY_ACCESS_LEVEL_RESTAURANT_OWNER = 'restaurant_owner';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'email_verified_at',
        'access_level',
        'is_admin',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_admin' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function restaurants(): HasMany
    {
        return $this->hasMany(Restaurant::class)->orderBy('name');
    }

    public function staffAssignments(): HasMany
    {
        return $this->hasMany(RestaurantStaffAssignment::class)->orderBy('restaurant_id');
    }

    public function staffRestaurants(): BelongsToMany
    {
        return $this->belongsToMany(Restaurant::class, 'restaurant_staff_assignments')
            ->withPivot('role')
            ->withTimestamps()
            ->orderBy('restaurants.name');
    }

    public function getRestaurantAttribute(): ?Restaurant
    {
        return $this->currentRestaurant();
    }

    public function currentRestaurant(): ?Restaurant
    {
        if ($this->isAdmin()) {
            return null;
        }

        $preferredRestaurantId = $this->preferredRestaurantId();

        if ($preferredRestaurantId) {
            $preferredRestaurant = $this->accessibleRestaurantsQuery()
                ->whereKey($preferredRestaurantId)
                ->first();

            if ($preferredRestaurant) {
                return $preferredRestaurant;
            }
        }

        return $this->accessibleRestaurantsQuery()->first();
    }

    public function accessibleRestaurantsQuery()
    {
        return Restaurant::query()
            ->where(function ($query): void {
                $query->where('user_id', $this->id)
                    ->orWhereHas('staffUsers', function ($staffQuery): void {
                        $staffQuery->where('users.id', $this->id);
                    });
            })
            ->with([
                'user:id,access_level,is_admin',
                'managerAssignment.user:id,name,email',
            ])
            ->distinct()
            ->orderBy('name');
    }

    public function accessibleRestaurantsCollection(): Collection
    {
        return $this->accessibleRestaurantsQuery()->get();
    }

    public function accessibleRestaurantsCount(): int
    {
        return $this->accessibleRestaurantsQuery()->count();
    }

    public function restaurantsCollection(): Collection
    {
        if ($this->relationLoaded('restaurants')) {
            /** @var Collection<int, Restaurant> $restaurants */
            $restaurants = $this->getRelation('restaurants');

            return $restaurants;
        }

        return $this->restaurants()->get();
    }

    public function restaurantsCount(): int
    {
        if ($this->relationLoaded('restaurants')) {
            return $this->restaurantsCollection()->count();
        }

        return $this->restaurants()->count();
    }

    public function hasMultipleRestaurants(): bool
    {
        return $this->accessibleRestaurantsCount() > 1;
    }

    public function ownsRestaurant(Restaurant $restaurant): bool
    {
        return (int) $restaurant->user_id === (int) $this->id;
    }

    public function ownsAnyRestaurant(): bool
    {
        return $this->restaurants()->exists();
    }

    public function canAccessRestaurant(Restaurant $restaurant): bool
    {
        if ($this->ownsRestaurant($restaurant)) {
            return true;
        }

        return $this->staffAssignments()
            ->where('restaurant_id', $restaurant->id)
            ->exists();
    }

    public function setCurrentRestaurant(Restaurant $restaurant): void
    {
        if (! $this->canAccessRestaurant($restaurant) || ! app()->bound('session')) {
            return;
        }

        app('session')->put('active_restaurant_id', $restaurant->id);
    }

    private function preferredRestaurantId(): ?int
    {
        if (! app()->bound('session')) {
            return null;
        }

        return app('session')->get('active_restaurant_id');
    }

    public function isAdmin(): bool
    {
        return $this->accessLevel() === self::ACCESS_LEVEL_SYSTEM_ADMIN || (bool) $this->is_admin;
    }

    public function accessLevel(): string
    {
        return self::normalizeAccessLevel($this->access_level, (bool) $this->is_admin);
    }

    public function accessLevelLabel(): string
    {
        return $this->accessLevelMeta()['label'] ?? 'Usuario';
    }

    public function accessLevelBlock(): string
    {
        return $this->accessLevelMeta()['block'] ?? 'Gestion';
    }

    public function accessLevelSummary(): string
    {
        return $this->accessLevelMeta()['summary'] ?? 'Acceso general al sistema.';
    }

    public function accessLevelMeta(): array
    {
        return self::planDefinitions()[$this->accessLevel()] ?? [
            'label' => 'Usuario',
            'block' => 'Gestion',
            'summary' => 'Acceso general al sistema.',
            'includes' => [],
        ];
    }

    public function canManageMultipleRestaurants(): bool
    {
        return $this->hasFeature(self::FEATURE_MULTI_BRANCH);
    }

    public function hasFeature(string $feature): bool
    {
        return $this->hasFeatureForRestaurant($feature, $this->currentRestaurant());
    }

    public function hasOwnedFeature(string $feature): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return match ($feature) {
            self::FEATURE_DIGITAL_MENU => $this->meetsAccessLevel(self::ACCESS_LEVEL_CORE),
            self::FEATURE_TABLE_MANAGEMENT,
            self::FEATURE_WAITER_PANEL,
            self::FEATURE_ORDER_MANAGEMENT => $this->meetsAccessLevel(self::ACCESS_LEVEL_BASIC),
            self::FEATURE_SELF_ORDERING,
            self::FEATURE_TABLE_QR,
            self::FEATURE_ADVANCED_REPORTS => $this->meetsAccessLevel(self::ACCESS_LEVEL_PROFESSIONAL),
            self::FEATURE_MULTI_BRANCH => $this->meetsAccessLevel(self::ACCESS_LEVEL_COMPLETE),
            default => false,
        };
    }

    public function hasFeatureForRestaurant(string $feature, ?Restaurant $restaurant): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($feature === self::FEATURE_MULTI_BRANCH) {
            if ($this->ownsAnyRestaurant()) {
                return $this->hasOwnedFeature($feature);
            }

            return $this->hasMultipleRestaurants() && ($restaurant?->supportsFeature($feature) ?? false);
        }

        if (! $restaurant) {
            return $this->hasOwnedFeature($feature);
        }

        if ($this->ownsRestaurant($restaurant)) {
            return $this->hasOwnedFeature($feature);
        }

        return $restaurant->supportsFeature($feature);
    }

    public function meetsAccessLevel(string $minimumAccessLevel): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return self::accessLevelRank($this->accessLevel()) >= self::accessLevelRank($minimumAccessLevel);
    }

    public function maxTablesAllowed(): ?int
    {
        if (! $this->hasFeature(self::FEATURE_TABLE_MANAGEMENT)) {
            return 0;
        }

        $restaurant = $this->currentRestaurant();

        if ($restaurant && ! $this->ownsRestaurant($restaurant)) {
            return $restaurant->ownerAccessLevel() === self::ACCESS_LEVEL_BASIC ? 10 : null;
        }

        return $this->accessLevel() === self::ACCESS_LEVEL_BASIC ? 10 : null;
    }

    public function restaurantRole(?Restaurant $restaurant = null): ?string
    {
        $restaurant ??= $this->currentRestaurant();

        if (! $restaurant) {
            return null;
        }

        if ($this->ownsRestaurant($restaurant)) {
            return RestaurantStaffAssignment::ROLE_OWNER;
        }

        return $this->staffAssignments()
            ->where('restaurant_id', $restaurant->id)
            ->value('role');
    }

    public function hasRestaurantRole(string|array $roles, ?Restaurant $restaurant = null): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $role = $this->restaurantRole($restaurant);
        $roles = is_array($roles) ? $roles : [$roles];

        return $role !== null && in_array($role, $roles, true);
    }

    public function restaurantRoleLabel(?Restaurant $restaurant = null): string
    {
        return RestaurantStaffAssignment::roleLabel($this->restaurantRole($restaurant));
    }

    public function restaurantRoleSummary(?Restaurant $restaurant = null): string
    {
        return RestaurantStaffAssignment::roleSummary($this->restaurantRole($restaurant));
    }

    public static function accessLevelOptions(): array
    {
        return collect(self::planDefinitions())
            ->mapWithKeys(fn (array $definition, string $accessLevel) => [$accessLevel => $definition['label']])
            ->all();
    }

    public static function planAccessLevelOptions(): array
    {
        return collect(self::planDefinitions())
            ->except(self::ACCESS_LEVEL_SYSTEM_ADMIN)
            ->mapWithKeys(fn (array $definition, string $accessLevel) => [$accessLevel => $definition['label']])
            ->all();
    }

    public static function planDefinitions(): array
    {
        return [
            self::ACCESS_LEVEL_SYSTEM_ADMIN => [
                'label' => 'Admin del sistema',
                'block' => 'Gobernar',
                'summary' => 'Gestion global del SaaS, usuarios, restaurantes y accesos.',
                'includes' => ['Panel admin', 'Usuarios', 'Restaurantes', 'Acceso total'],
            ],
            self::ACCESS_LEVEL_CORE => [
                'label' => 'Core - Menu digital',
                'block' => 'Vender',
                'summary' => 'Publica la carta digital y capta pedidos o consultas por WhatsApp.',
                'includes' => ['Menu publico', 'Categorias y productos', 'WhatsApp', '1 restaurante'],
            ],
            self::ACCESS_LEVEL_BASIC => [
                'label' => 'Basico - Operacion',
                'block' => 'Operar',
                'summary' => 'Gestiona mesas, pedidos y flujo operativo diario dentro del local.',
                'includes' => ['Hasta 10 mesas', 'Panel de mesero', 'Ordenes', 'Notificaciones'],
            ],
            self::ACCESS_LEVEL_PROFESSIONAL => [
                'label' => 'Profesional - Automatizacion',
                'block' => 'Automatizar y analizar',
                'summary' => 'Activa pedidos por QR y reportes para reducir trabajo manual y medir mejor.',
                'includes' => ['QR por mesa', 'Pedidos autonomos', 'Mesas ilimitadas', 'Reportes avanzados'],
            ],
            self::ACCESS_LEVEL_COMPLETE => [
                'label' => 'Completo - Multi-sucursal',
                'block' => 'Escalar',
                'summary' => 'Opera varias sedes bajo una sola cuenta y cambia entre restaurantes.',
                'includes' => ['Multiples restaurantes', 'Cambio de sede', 'Base para consolidado', 'Base para integraciones'],
            ],
        ];
    }

    public static function featureDefinitions(): array
    {
        return [
            self::FEATURE_DIGITAL_MENU => [
                'label' => 'menu digital',
                'minimum_access_level' => self::ACCESS_LEVEL_CORE,
            ],
            self::FEATURE_TABLE_MANAGEMENT => [
                'label' => 'gestion de mesas',
                'minimum_access_level' => self::ACCESS_LEVEL_BASIC,
            ],
            self::FEATURE_WAITER_PANEL => [
                'label' => 'panel de mesero',
                'minimum_access_level' => self::ACCESS_LEVEL_BASIC,
            ],
            self::FEATURE_ORDER_MANAGEMENT => [
                'label' => 'gestion de ordenes',
                'minimum_access_level' => self::ACCESS_LEVEL_BASIC,
            ],
            self::FEATURE_SELF_ORDERING => [
                'label' => 'pedidos autonomos',
                'minimum_access_level' => self::ACCESS_LEVEL_PROFESSIONAL,
            ],
            self::FEATURE_TABLE_QR => [
                'label' => 'QR por mesa',
                'minimum_access_level' => self::ACCESS_LEVEL_PROFESSIONAL,
            ],
            self::FEATURE_ADVANCED_REPORTS => [
                'label' => 'reportes avanzados',
                'minimum_access_level' => self::ACCESS_LEVEL_PROFESSIONAL,
            ],
            self::FEATURE_MULTI_BRANCH => [
                'label' => 'multi-sucursal',
                'minimum_access_level' => self::ACCESS_LEVEL_COMPLETE,
            ],
        ];
    }

    public static function featureGateMessage(string $feature): string
    {
        $featureDefinition = self::featureDefinitions()[$feature] ?? null;

        if (! $featureDefinition) {
            return 'Tu plan actual no incluye este apartado.';
        }

        $requiredPlan = self::planDefinitions()[$featureDefinition['minimum_access_level']] ?? null;

        if (! $requiredPlan) {
            return 'Tu plan actual no incluye este apartado.';
        }

        return 'Este apartado corresponde al plan '.$requiredPlan['label'].' y al bloque de valor "'.$requiredPlan['block'].'".';
    }

    public static function normalizeAccessLevel(?string $accessLevel, bool $isAdmin = false): string
    {
        if ($isAdmin || $accessLevel === self::ACCESS_LEVEL_SYSTEM_ADMIN) {
            return self::ACCESS_LEVEL_SYSTEM_ADMIN;
        }

        return match ($accessLevel) {
            self::ACCESS_LEVEL_CORE => self::ACCESS_LEVEL_CORE,
            self::ACCESS_LEVEL_BASIC => self::ACCESS_LEVEL_BASIC,
            self::ACCESS_LEVEL_PROFESSIONAL => self::ACCESS_LEVEL_PROFESSIONAL,
            self::ACCESS_LEVEL_COMPLETE => self::ACCESS_LEVEL_COMPLETE,
            self::LEGACY_ACCESS_LEVEL_MULTI_RESTAURANT_OWNER => self::ACCESS_LEVEL_COMPLETE,
            self::LEGACY_ACCESS_LEVEL_RESTAURANT_OWNER, null, '' => self::ACCESS_LEVEL_PROFESSIONAL,
            default => self::ACCESS_LEVEL_PROFESSIONAL,
        };
    }

    private static function accessLevelRank(string $accessLevel): int
    {
        return match (self::normalizeAccessLevel($accessLevel)) {
            self::ACCESS_LEVEL_CORE => 1,
            self::ACCESS_LEVEL_BASIC => 2,
            self::ACCESS_LEVEL_PROFESSIONAL => 3,
            self::ACCESS_LEVEL_COMPLETE => 4,
            default => 0,
        };
    }
}
