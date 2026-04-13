<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

class Restaurant extends Model
{
    /** @use HasFactory<\Database\Factories\RestaurantFactory> */
    use HasFactory;

    public const DEFAULT_PUBLIC_MENU_HEADER_BACKGROUND = '#ffffff';

    public const DEFAULT_PUBLIC_MENU_MAIN_BACKGROUND = '#f6f4ef';

    public const DEFAULT_PUBLIC_MENU_HERO_KICKER = 'Lo mejor de tu carta';

    public const DEFAULT_PUBLIC_MENU_HERO_TITLE = 'Elige tu antojo, suma un extra y arma un pedido que realmente provoque.';

    public const DEFAULT_PUBLIC_MENU_HERO_BODY = 'Revisa lo más pedido, descubre acompañamientos y encuentra rápido bebidas, fondos, postres o combos para completar tu mesa.';

    public const DEFAULT_PUBLIC_MENU_HERO_GRADIENT_FROM = '#0f172a';

    public const DEFAULT_PUBLIC_MENU_HERO_GRADIENT_VIA = '#0f766e';

    public const DEFAULT_PUBLIC_MENU_HERO_GRADIENT_TO = '#2563eb';

    public const PUBLIC_MENU_APPEARANCE_PRESETS = [
        'claro' => [
            'group' => 'general',
            'label' => 'Claro limpio',
            'description' => 'Base neutra, luminosa y flexible para cualquier tipo de carta.',
            'icon' => 'mdi:white-balance-sunny',
            'header' => '#ffffff',
            'main' => '#f6f4ef',
            'hero_kicker' => 'Fresco y directo',
            'hero_title' => 'Una carta clara para elegir rápido y pedir mejor.',
            'hero_body' => 'Perfecto para mostrar productos, categorías y promociones con una estética limpia que no distrae.',
            'hero_gradient_from' => '#1f2937',
            'hero_gradient_via' => '#475569',
            'hero_gradient_to' => '#94a3b8',
        ],
        'cafe' => [
            'group' => 'general',
            'label' => 'Cafe tostado',
            'description' => 'Ideal para cafeterias, brunch y postres con tono calido.',
            'icon' => 'mdi:coffee',
            'header' => '#4b2e2b',
            'main' => '#f4e7da',
            'hero_kicker' => 'Aroma de casa',
            'hero_title' => 'Destaca cafés, brunch y antojos con un tono cálido y cercano.',
            'hero_body' => 'Haz que el cliente encuentre rápido bebidas, panadería, postres o combos de media mañana.',
            'hero_gradient_from' => '#3f2a1d',
            'hero_gradient_via' => '#7c4a2d',
            'hero_gradient_to' => '#c08457',
        ],
        'oscuro' => [
            'group' => 'general',
            'label' => 'Oscuro elegante',
            'description' => 'Contraste alto para marcas premium, parrillas o bares.',
            'icon' => 'mdi:weather-night',
            'header' => '#111827',
            'main' => '#dfe7f2',
            'hero_kicker' => 'Carácter premium',
            'hero_title' => 'Presenta tu carta con más contraste, peso visual y presencia de marca.',
            'hero_body' => 'Funciona bien para propuestas gourmet, noches especiales y menús con ticket medio más alto.',
            'hero_gradient_from' => '#020617',
            'hero_gradient_via' => '#312e81',
            'hero_gradient_to' => '#0f766e',
        ],
        'organico' => [
            'group' => 'general',
            'label' => 'Verde organico',
            'description' => 'Funciona bien para propuestas frescas, saludables o caseras.',
            'icon' => 'mdi:leaf',
            'header' => '#0f766e',
            'main' => '#ecfdf5',
            'hero_kicker' => 'Frescura visible',
            'hero_title' => 'Haz que la carta transmita ingredientes frescos y una propuesta más natural.',
            'hero_body' => 'Útil para ensaladas, bowls, cocina casera o menús saludables con lectura ligera.',
            'hero_gradient_from' => '#064e3b',
            'hero_gradient_via' => '#0f766e',
            'hero_gradient_to' => '#34d399',
        ],
        'cafeteria' => [
            'group' => 'negocio',
            'label' => 'Cafeteria',
            'description' => 'Tonos calidos para cafes, brunch, panaderia y postres.',
            'icon' => 'mdi:coffee-outline',
            'header' => '#6f4e37',
            'main' => '#f5ede3',
            'hero_kicker' => 'Recién servido',
            'hero_title' => 'Invita a pedir café, panadería y postres con un hero que abre el apetito.',
            'hero_body' => 'Ideal para destacar desayunos, bebidas calientes, combos de brunch y vitrinas dulces.',
            'hero_gradient_from' => '#432818',
            'hero_gradient_via' => '#6f4e37',
            'hero_gradient_to' => '#dda15e',
        ],
        'bar' => [
            'group' => 'negocio',
            'label' => 'Bar nocturno',
            'description' => 'Contraste intenso para cocteles, piqueos y ambiente premium.',
            'icon' => 'mdi:glass-cocktail',
            'header' => '#1f1b2e',
            'main' => '#e8e1f5',
            'hero_kicker' => 'Noche y mezcla',
            'hero_title' => 'Pon en primer plano cocteles, piqueos y una atmósfera más sofisticada.',
            'hero_body' => 'Acompaña bien cartas breves de autor, promos nocturnas y experiencias para compartir.',
            'hero_gradient_from' => '#120c1f',
            'hero_gradient_via' => '#4c1d95',
            'hero_gradient_to' => '#be185d',
        ],
        'hamburgueseria' => [
            'group' => 'negocio',
            'label' => 'Hamburgueseria',
            'description' => 'Paleta fuerte y apetecible para burgers, papas y combos.',
            'icon' => 'mdi:hamburger',
            'header' => '#7c2d12',
            'main' => '#fff1e6',
            'hero_kicker' => 'Directo al antojo',
            'hero_title' => 'Empuja combos, burgers y extras con un hero más intenso y apetecible.',
            'hero_body' => 'Diseñado para resaltar papas, salsas, bebidas y promociones de ticket completo.',
            'hero_gradient_from' => '#431407',
            'hero_gradient_via' => '#b45309',
            'hero_gradient_to' => '#dc2626',
        ],
        'polleria' => [
            'group' => 'negocio',
            'label' => 'Polleria',
            'description' => 'Colores energicos para pollos, brasas, combos familiares y salsas.',
            'icon' => 'mdi:food-drumstick-outline',
            'header' => '#b45309',
            'main' => '#fff7d6',
            'hero_kicker' => 'Brasa y combo',
            'hero_title' => 'Haz que el hero venda pollos, guarniciones y pedidos familiares desde el inicio.',
            'hero_body' => 'Útil para cartas con combos grandes, salsas, bebidas y promociones de fin de semana.',
            'hero_gradient_from' => '#78350f',
            'hero_gradient_via' => '#b45309',
            'hero_gradient_to' => '#f59e0b',
        ],
    ];

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'whatsapp_number',
        'logo',
        'public_menu_header_background',
        'public_menu_main_background',
        'public_menu_hero_kicker',
        'public_menu_hero_title',
        'public_menu_hero_body',
        'public_menu_hero_gradient_from',
        'public_menu_hero_gradient_via',
        'public_menu_hero_gradient_to',
    ];

    protected function casts(): array
    {
        return [];
    }
    
    /**
     * Usuario propietario del restaurante
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function staffAssignments(): HasMany
    {
        return $this->hasMany(RestaurantStaffAssignment::class)->orderBy('role')->orderBy('id');
    }

    public function managerAssignment(): HasOne
    {
        return $this->hasOne(RestaurantStaffAssignment::class)
            ->where('role', RestaurantStaffAssignment::ROLE_MANAGER);
    }

    public function staffUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'restaurant_staff_assignments')
            ->withPivot('role')
            ->withTimestamps()
            ->orderBy('users.name');
    }

    /**
     * Categorías del menú
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class)->orderBy('sort_order');
    }

    /**
     * Productos del restaurante (a través de categorías)
     */
    public function products(): HasManyThrough
    {
        return $this->hasManyThrough(Product::class, Category::class);
    }

    public function combos(): HasMany
    {
        return $this->hasMany(Combo::class)->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Mesas del restaurante
     */
    public function tables(): HasMany
    {
        return $this->hasMany(Table::class);
    }

    /**
     * Órdenes/pedidos del restaurante
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(PublicMenuPromotion::class)->orderBy('sort_order')->orderBy('id');
    }

    public function orderPromotions(): HasMany
    {
        return $this->hasMany(OrderPromotion::class)->orderBy('id');
    }

    /**
     * Órdenes activas (no pagadas ni canceladas)
     */
    public function activeOrders()
    {
        return $this->orders()->active();
    }

    /**
     * Órdenes del día
     */
    public function todayOrders()
    {
        return $this->orders()->onLocalDay();
    }

    /**
     * Enlace wa.me usando solo dígitos del número guardado.
     */
    public function getWhatsappUrlAttribute(): ?string
    {
        if (!$this->whatsapp_number) {
            return null;
        }
        
        $digits = preg_replace('/\D/', '', $this->whatsapp_number);
        
        return $digits !== '' ? 'https://wa.me/' . $digits : null;
    }

    public function ownerAccessLevel(): string
    {
        return $this->relationLoaded('user')
            ? ($this->user?->accessLevel() ?? User::ACCESS_LEVEL_PROFESSIONAL)
            : ($this->user()->first()?->accessLevel() ?? User::ACCESS_LEVEL_PROFESSIONAL);
    }

    public function supportsFeature(string $feature): bool
    {
        $owner = $this->relationLoaded('user') ? $this->user : $this->user()->first();

        return (bool) $owner?->hasOwnedFeature($feature);
    }

    public static function normalizeHexColor(?string $color, string $default): string
    {
        if (is_string($color) && preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            return strtolower($color);
        }

        return $default;
    }

    public function getResolvedPublicMenuHeaderBackgroundAttribute(): string
    {
        return static::normalizeHexColor($this->public_menu_header_background, static::DEFAULT_PUBLIC_MENU_HEADER_BACKGROUND);
    }

    public function getResolvedPublicMenuMainBackgroundAttribute(): string
    {
        return static::normalizeHexColor($this->public_menu_main_background, static::DEFAULT_PUBLIC_MENU_MAIN_BACKGROUND);
    }

    public function getResolvedPublicMenuHeroKickerAttribute(): string
    {
        return filled($this->public_menu_hero_kicker)
            ? $this->public_menu_hero_kicker
            : static::DEFAULT_PUBLIC_MENU_HERO_KICKER;
    }

    public function getResolvedPublicMenuHeroTitleAttribute(): string
    {
        return filled($this->public_menu_hero_title)
            ? $this->public_menu_hero_title
            : static::DEFAULT_PUBLIC_MENU_HERO_TITLE;
    }

    public function getResolvedPublicMenuHeroBodyAttribute(): string
    {
        return filled($this->public_menu_hero_body)
            ? $this->public_menu_hero_body
            : static::DEFAULT_PUBLIC_MENU_HERO_BODY;
    }

    public function getResolvedPublicMenuHeroGradientFromAttribute(): string
    {
        return static::normalizeHexColor($this->public_menu_hero_gradient_from, static::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_FROM);
    }

    public function getResolvedPublicMenuHeroGradientViaAttribute(): string
    {
        return static::normalizeHexColor($this->public_menu_hero_gradient_via, static::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_VIA);
    }

    public function getResolvedPublicMenuHeroGradientToAttribute(): string
    {
        return static::normalizeHexColor($this->public_menu_hero_gradient_to, static::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_TO);
    }

    /**
     * Boot del modelo
     */
    public static function boot()
    {
        parent::boot();
        
        static::creating(function ($restaurant) {
            if (empty($restaurant->slug)) {
                $restaurant->slug = Str::slug($restaurant->name) . '-' . $restaurant->user_id;
            }
        });
    }
}