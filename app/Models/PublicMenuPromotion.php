<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PublicMenuPromotion extends Model
{
    use HasFactory;

    public const THEME_LABELS = [
        'emerald' => 'Verde fresco',
        'sunset' => 'Naranja intenso',
        'berry' => 'Rojo vibrante',
        'midnight' => 'Oscuro premium',
    ];

    public const VARIANT_LABELS = [
        'spotlight' => 'Principal',
        'split' => 'Dividida',
        'banner' => 'Franja',
    ];

    public const DISPLAY_MODE_LABELS = [
        'inline' => 'Bloque antes de categorías',
        'strip' => 'Franja fija destacada',
        'popup' => 'Popup al abrir',
        'category' => 'Promoción por categoría',
    ];

    public const CTA_STYLE_LABELS = [
        'solid' => 'Sólido',
        'soft' => 'Suave',
        'outline' => 'Outline',
        'ghost' => 'Ghost',
    ];

    public const CONTENT_ALIGNMENT_LABELS = [
        'left' => 'Izquierda',
        'center' => 'Centrado',
        'right' => 'Derecha',
        'apart' => 'Distribuido',
    ];

    public const IMAGE_FIT_LABELS = [
        'cover' => 'Cubrir',
        'contain' => 'Contener',
    ];

    public const DECORATION_STYLE_LABELS = [
        'none' => 'Limpio',
        'glow' => 'Glow',
        'glass' => 'Glass',
        'outline' => 'Contorno',
        'pattern' => 'Textura',
    ];

    public const COMPOSITION_STYLE_LABELS = [
        'editorial' => 'Editorial premium',
        'commercial' => 'Comercial fuerte',
        'modular' => 'Modular moderno',
    ];

    public const CUSTOM_ICON_SHAPE_LABELS = [
        'square' => 'Cuadrado',
        'rounded' => 'Redondeado',
        'circle' => 'Circular',
    ];

    public const OPPORTUNITY_ICON_OPTIONS = [
        'percent' => [
            'label' => 'Descuento',
            'icon' => 'mdi:brightness-percent',
            'preview_glyph' => '%',
        ],
        'clock' => [
            'label' => 'Reloj',
            'icon' => 'mdi:clock-outline',
            'preview_glyph' => '!',
        ],
        'tag' => [
            'label' => 'Etiqueta',
            'icon' => 'mdi:tag-outline',
            'preview_glyph' => '#',
        ],
        'star' => [
            'label' => 'Estrella',
            'icon' => 'mdi:star-four-points-circle-outline',
            'preview_glyph' => '*',
        ],
        'fire' => [
            'label' => 'Fuego',
            'icon' => 'mdi:fire-circle',
            'preview_glyph' => '~',
        ],
        'gift' => [
            'label' => 'Regalo',
            'icon' => 'mdi:gift-outline',
            'preview_glyph' => '+',
        ],
        'sparkles' => [
            'label' => 'Destello',
            'icon' => 'mdi:auto-fix',
            'preview_glyph' => '^',
        ],
        'ticket' => [
            'label' => 'Ticket',
            'icon' => 'mdi:ticket-percent-outline',
            'preview_glyph' => '=',
        ],
        'heart' => [
            'label' => 'Corazon',
            'icon' => 'mdi:heart-outline',
            'preview_glyph' => '<3',
        ],
        'medal' => [
            'label' => 'Medalla',
            'icon' => 'mdi:medal-outline',
            'preview_glyph' => '@',
        ],
        'lightning' => [
            'label' => 'Rayo',
            'icon' => 'mdi:lightning-bolt-outline',
            'preview_glyph' => '/',
        ],
    ];

    public const PROMOTION_APPEARANCE_PRESETS = [
        'impacto-comercial' => [
            'group' => 'general',
            'label' => 'Impacto comercial',
            'description' => 'Sello de oferta, CTA fuerte y lectura rápida para campañas de conversión.',
            'icon' => 'mdi:brightness-percent',
            'theme' => 'sunset',
            'variant' => 'spotlight',
            'background_start' => '#fff4e8',
            'background_end' => '#fdba74',
            'cta_style' => 'solid',
            'content_alignment' => 'left',
            'composition_style' => 'commercial',
            'image_fit' => 'cover',
            'decoration_style' => 'glow',
        ],
        'editorial-premium' => [
            'group' => 'general',
            'label' => 'Editorial premium',
            'description' => 'Más aire, tipografía protagonista y composición elegante para piezas cuidadas.',
            'icon' => 'mdi:creation-outline',
            'theme' => 'berry',
            'variant' => 'split',
            'background_start' => '#fff7fb',
            'background_end' => '#ddd6fe',
            'cta_style' => 'outline',
            'content_alignment' => 'left',
            'composition_style' => 'editorial',
            'image_fit' => 'contain',
            'decoration_style' => 'glass',
        ],
        'modular-vivo' => [
            'group' => 'general',
            'label' => 'Modular vivo',
            'description' => 'Más estructura visual con bloques de apoyo y una lectura por secciones.',
            'icon' => 'mdi:view-grid-plus-outline',
            'theme' => 'emerald',
            'variant' => 'spotlight',
            'background_start' => '#f5fbff',
            'background_end' => '#bfdbfe',
            'cta_style' => 'soft',
            'content_alignment' => 'center',
            'composition_style' => 'modular',
            'image_fit' => 'cover',
            'decoration_style' => 'outline',
        ],
        'fresco-claro' => [
            'group' => 'general',
            'label' => 'Fresco claro',
            'description' => 'Limpio y luminoso para promos suaves de ticket medio.',
            'icon' => 'mdi:white-balance-sunny',
            'theme' => 'emerald',
            'variant' => 'spotlight',
            'background_start' => '#ffffff',
            'background_end' => '#dcedfb',
            'cta_style' => 'soft',
            'content_alignment' => 'left',
            'composition_style' => 'editorial',
            'image_fit' => 'cover',
            'decoration_style' => 'none',
        ],
        'calido-directo' => [
            'group' => 'general',
            'label' => 'Calido directo',
            'description' => 'Empuja combos y llamados a la accion con mas energia.',
            'icon' => 'mdi:fire-circle',
            'theme' => 'sunset',
            'variant' => 'banner',
            'background_start' => '#fff7ed',
            'background_end' => '#fdba74',
            'cta_style' => 'solid',
            'content_alignment' => 'apart',
            'composition_style' => 'commercial',
            'image_fit' => 'cover',
            'decoration_style' => 'glow',
        ],
        'berry-premium' => [
            'group' => 'general',
            'label' => 'Berry premium',
            'description' => 'Una promo mas editorial para campañas con foco visual.',
            'icon' => 'mdi:star-four-points-circle',
            'theme' => 'berry',
            'variant' => 'split',
            'background_start' => '#fff1f2',
            'background_end' => '#c7d2fe',
            'cta_style' => 'outline',
            'content_alignment' => 'left',
            'composition_style' => 'editorial',
            'image_fit' => 'contain',
            'decoration_style' => 'pattern',
        ],
        'midnight-club' => [
            'group' => 'general',
            'label' => 'Midnight club',
            'description' => 'Contraste alto para mensajes nocturnos o mas exclusivos.',
            'icon' => 'mdi:weather-night',
            'theme' => 'midnight',
            'variant' => 'banner',
            'background_start' => '#0f172a',
            'background_end' => '#0f766e',
            'cta_style' => 'ghost',
            'content_alignment' => 'right',
            'composition_style' => 'editorial',
            'image_fit' => 'cover',
            'decoration_style' => 'glow',
        ],
        'editorial-soft' => [
            'group' => 'general',
            'label' => 'Editorial soft',
            'description' => 'Más aire visual para promos con tono elegante y CTA suave.',
            'icon' => 'mdi:creation-outline',
            'theme' => 'berry',
            'variant' => 'spotlight',
            'background_start' => '#fff7fb',
            'background_end' => '#ddd6fe',
            'cta_style' => 'soft',
            'content_alignment' => 'right',
            'composition_style' => 'editorial',
            'image_fit' => 'contain',
            'decoration_style' => 'glass',
        ],
        'cafeteria-dulce' => [
            'group' => 'negocio',
            'label' => 'Cafeteria',
            'description' => 'Ideal para panaderia, brunch y bebidas calientes.',
            'icon' => 'mdi:coffee-outline',
            'theme' => 'sunset',
            'variant' => 'split',
            'background_start' => '#fff7ed',
            'background_end' => '#fde68a',
            'cta_style' => 'solid',
            'content_alignment' => 'left',
            'composition_style' => 'modular',
            'image_fit' => 'contain',
            'decoration_style' => 'none',
        ],
        'bar-nocturno' => [
            'group' => 'negocio',
            'label' => 'Bar nocturno',
            'description' => 'Pensado para cocteles, happy hour y ambiente premium.',
            'icon' => 'mdi:glass-cocktail',
            'theme' => 'midnight',
            'variant' => 'spotlight',
            'background_start' => '#111827',
            'background_end' => '#155e75',
            'cta_style' => 'ghost',
            'content_alignment' => 'center',
            'composition_style' => 'editorial',
            'image_fit' => 'cover',
            'decoration_style' => 'glow',
        ],
        'burger-boost' => [
            'group' => 'negocio',
            'label' => 'Hamburgueseria',
            'description' => 'Mas apetito visual para combos, extras y promociones rapidas.',
            'icon' => 'mdi:hamburger',
            'theme' => 'sunset',
            'variant' => 'spotlight',
            'background_start' => '#fff1e6',
            'background_end' => '#fdba74',
            'cta_style' => 'solid',
            'content_alignment' => 'apart',
            'composition_style' => 'commercial',
            'image_fit' => 'cover',
            'decoration_style' => 'outline',
        ],
        'postre-firma' => [
            'group' => 'negocio',
            'label' => 'Postres',
            'description' => 'Un look suave y expresivo para piezas mas golosas o delicadas.',
            'icon' => 'mdi:cupcake',
            'theme' => 'berry',
            'variant' => 'banner',
            'background_start' => '#fff1f2',
            'background_end' => '#fbcfe8',
            'cta_style' => 'outline',
            'content_alignment' => 'center',
            'composition_style' => 'editorial',
            'image_fit' => 'contain',
            'decoration_style' => 'pattern',
        ],
    ];

    public function operationalPromotion(): HasOne
    {
        return $this->hasOne(OrderPromotion::class, 'public_menu_promotion_id');
    }

    public const THEME_BACKGROUND_DEFAULTS = [
        'emerald' => ['start' => '#ffffff', 'end' => '#dcedfb'],
        'sunset' => ['start' => '#fff7ed', 'end' => '#fde68a'],
        'berry' => ['start' => '#fff1f2', 'end' => '#c7d2fe'],
        'midnight' => ['start' => '#0f172a', 'end' => '#0f766e'],
    ];

    public const THEMES = [
        'emerald',
        'sunset',
        'berry',
        'midnight',
    ];

    public const VARIANTS = [
        'spotlight',
        'split',
        'banner',
    ];

    public const DISPLAY_MODES = [
        'inline',
        'strip',
        'popup',
        'category',
    ];

    public const IMAGE_FRAMES = [
        'landscape',
        'square',
    ];

    public const CTA_STYLES = [
        'solid',
        'soft',
        'outline',
        'ghost',
    ];

    public const CONTENT_ALIGNMENTS = [
        'left',
        'center',
        'right',
        'apart',
    ];

    public const IMAGE_FITS = [
        'cover',
        'contain',
    ];

    public const DECORATION_STYLES = [
        'none',
        'glow',
        'glass',
        'outline',
        'pattern',
    ];

    public const COMPOSITION_STYLES = [
        'editorial',
        'commercial',
        'modular',
    ];

    public const CUSTOM_ICON_SHAPES = [
        'square',
        'rounded',
        'circle',
    ];

    protected $fillable = [
        'restaurant_id',
        'category_id',
        'badge',
        'title',
        'body',
        'starts_at',
        'ends_at',
        'theme',
        'layout_variant',
        'display_mode',
        'background_color_start',
        'background_color_end',
        'image_path',
        'image_as_background',
        'image_frame',
        'image_only',
        'cta_label',
        'cta_url',
        'cta_style',
        'content_alignment',
        'composition_style',
        'image_fit',
        'decoration_style',
        'opportunity_primary_icon',
        'opportunity_primary_label',
        'opportunity_primary_value',
        'opportunity_primary_custom_icon_path',
        'opportunity_primary_custom_icon_shape',
        'opportunity_secondary_icon',
        'opportunity_secondary_label',
        'opportunity_secondary_value',
        'opportunity_secondary_custom_icon_path',
        'opportunity_secondary_custom_icon_shape',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'is_active' => 'boolean',
            'image_as_background' => 'boolean',
            'image_only' => 'boolean',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function scopeActiveForPublicMenu(Builder $query): Builder
    {
        $today = today()->toDateString();

        return $query
            ->where('is_active', true)
            ->where(function (Builder $inner) {
                $inner
                    ->whereNotNull('badge')->where('badge', '!=', '')
                    ->orWhereNotNull('title')->where('title', '!=', '')
                    ->orWhereNotNull('body')->where('body', '!=', '')
                    ->orWhereNotNull('image_path')->where('image_path', '!=', '')
                    ->orWhereNotNull('cta_label')->where('cta_label', '!=', '')
                    ->orWhereNotNull('cta_url')->where('cta_url', '!=', '');
            })
            ->where(function (Builder $inner) use ($today) {
                $inner->whereNull('starts_at')->orWhereDate('starts_at', '<=', $today);
            })
            ->where(function (Builder $inner) use ($today) {
                $inner->whereNull('ends_at')->orWhereDate('ends_at', '>=', $today);
            });
    }

    public function hasContent(): bool
    {
        return filled($this->badge)
            || filled($this->title)
            || filled($this->body)
            || filled($this->image_path)
            || filled($this->cta_label)
            || filled($this->cta_url);
    }

    public function isCurrentlyActive(): bool
    {
        if (! $this->is_active || ! $this->hasContent()) {
            return false;
        }

        $today = today();

        if ($this->starts_at && $today->lt($this->starts_at)) {
            return false;
        }

        if ($this->ends_at && $today->gt($this->ends_at)) {
            return false;
        }

        return true;
    }

    public function getScheduleLabelAttribute(): ?string
    {
        if ($this->starts_at && $this->ends_at) {
            return 'Válida del '.$this->starts_at->format('d/m/Y').' al '.$this->ends_at->format('d/m/Y');
        }

        if ($this->starts_at) {
            return 'Disponible desde '.$this->starts_at->format('d/m/Y');
        }

        if ($this->ends_at) {
            return 'Disponible hasta '.$this->ends_at->format('d/m/Y');
        }

        return null;
    }

    public function getThemeLabelAttribute(): string
    {
        return static::themeLabel($this->theme);
    }

    public function getVariantLabelAttribute(): string
    {
        return static::variantLabel($this->layout_variant);
    }

    public function getDisplayModeLabelAttribute(): string
    {
        return static::displayModeLabel($this->display_mode);
    }

    public function getCtaStyleLabelAttribute(): string
    {
        return static::ctaStyleLabel($this->cta_style);
    }

    public function getContentAlignmentLabelAttribute(): string
    {
        return static::contentAlignmentLabel($this->content_alignment);
    }

    public function getCompositionStyleLabelAttribute(): string
    {
        return static::compositionStyleLabel($this->composition_style);
    }

    public function getImageFitLabelAttribute(): string
    {
        return static::imageFitLabel($this->image_fit);
    }

    public function getDecorationStyleLabelAttribute(): string
    {
        return static::decorationStyleLabel($this->decoration_style);
    }

    public static function normalizeHexColor(?string $color, ?string $default = null): ?string
    {
        if (is_string($color) && preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            return strtolower($color);
        }

        return $default;
    }

    public static function themeBackgroundDefaults(string $theme): array
    {
        return static::THEME_BACKGROUND_DEFAULTS[$theme] ?? static::THEME_BACKGROUND_DEFAULTS['emerald'];
    }

    public static function themeLabel(?string $theme): string
    {
        return static::THEME_LABELS[$theme] ?? static::THEME_LABELS['emerald'];
    }

    public static function variantLabel(?string $variant): string
    {
        return static::VARIANT_LABELS[$variant] ?? static::VARIANT_LABELS['spotlight'];
    }

    public static function displayModeLabel(?string $displayMode): string
    {
        return static::DISPLAY_MODE_LABELS[$displayMode] ?? static::DISPLAY_MODE_LABELS['inline'];
    }

    public static function ctaStyleLabel(?string $ctaStyle): string
    {
        return static::CTA_STYLE_LABELS[$ctaStyle] ?? static::CTA_STYLE_LABELS['solid'];
    }

    public static function contentAlignmentLabel(?string $alignment): string
    {
        return static::CONTENT_ALIGNMENT_LABELS[$alignment] ?? static::CONTENT_ALIGNMENT_LABELS['left'];
    }

    public static function compositionStyleLabel(?string $compositionStyle): string
    {
        return static::COMPOSITION_STYLE_LABELS[$compositionStyle] ?? static::COMPOSITION_STYLE_LABELS['editorial'];
    }

    public static function imageFitLabel(?string $imageFit): string
    {
        return static::IMAGE_FIT_LABELS[$imageFit] ?? static::IMAGE_FIT_LABELS['cover'];
    }

    public static function decorationStyleLabel(?string $decorationStyle): string
    {
        return static::DECORATION_STYLE_LABELS[$decorationStyle] ?? static::DECORATION_STYLE_LABELS['none'];
    }

    public static function opportunityIconOptions(): array
    {
        return static::OPPORTUNITY_ICON_OPTIONS;
    }

    public static function opportunityIconOption(?string $iconKey): array
    {
        return static::OPPORTUNITY_ICON_OPTIONS[$iconKey] ?? static::OPPORTUNITY_ICON_OPTIONS['percent'];
    }

    public static function customIconShapeOptions(): array
    {
        return collect(static::CUSTOM_ICON_SHAPE_LABELS)
            ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
            ->values()
            ->all();
    }

    public static function customIconShapeLabel(?string $shape): string
    {
        return static::CUSTOM_ICON_SHAPE_LABELS[$shape] ?? static::CUSTOM_ICON_SHAPE_LABELS['rounded'];
    }

    public function getResolvedBackgroundColorStartAttribute(): string
    {
        return static::normalizeHexColor(
            $this->background_color_start,
            static::themeBackgroundDefaults($this->theme)['start'],
        ) ?? static::themeBackgroundDefaults($this->theme)['start'];
    }

    public function getResolvedBackgroundColorEndAttribute(): string
    {
        return static::normalizeHexColor(
            $this->background_color_end,
            static::themeBackgroundDefaults($this->theme)['end'],
        ) ?? static::themeBackgroundDefaults($this->theme)['end'];
    }

    public static function appearancePreset(string $presetKey): ?array
    {
        return static::PROMOTION_APPEARANCE_PRESETS[$presetKey] ?? null;
    }
}