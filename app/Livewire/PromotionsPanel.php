<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\OrderDiscount;
use App\Models\OrderPromotion;
use App\Models\Product;
use App\Models\PublicMenuPromotion;
use App\Models\Restaurant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class PromotionsPanel extends Component
{
    use WithFileUploads;

    private const IMAGE_WARNING_TOLERANCE = 0.18;
    private const OPPORTUNITY_ICON_SIZE = 96;
    private const OPPORTUNITY_ICON_PADDING = 12;
    private const PHRASE_LIBRARY = [
        'general' => [
            'label' => '🍔 Promociones generales',
            'icon' => 'mdi:silverware-fork-knife',
            'icon_classes' => 'text-orange-600',
            'icon_shell_classes' => 'bg-orange-100 text-orange-700',
            'target' => 'body',
            'target_label' => 'Descripción',
            'phrases' => [
                '¡Hoy es el día perfecto para darte un gusto! 🍽️',
                'Disfruta más por menos, solo por tiempo limitado',
                'Sabores que conquistan… precios que enamoran',
                'La mejor excusa para salir a comer está aquí',
                'Porque te lo mereces: calidad + buen precio',
                'Más sabor, menos gasto',
                'Comer rico nunca fue tan fácil',
            ],
        ],
        'offers' => [
            'label' => '🔥 Ofertas y descuentos',
            'icon' => 'mdi:brightness-percent',
            'icon_classes' => 'text-rose-600',
            'icon_shell_classes' => 'bg-rose-100 text-rose-700',
            'target' => 'body',
            'target_label' => 'Descripción',
            'phrases' => [
                '¡Aprovecha nuestras ofertas exclusivas!',
                'Solo por hoy: ¡no te lo puedes perder!',
                'Promoción válida por tiempo limitado',
                'Descuentos irresistibles para tu antojo',
                'Hoy comes mejor pagando menos',
                '¡Corre que se acaba! ⏳',
                'Doble sabor, mitad de precio',
            ],
        ],
        'combos' => [
            'label' => '🍕 Combos y packs',
            'icon' => 'mdi:food-outline',
            'icon_classes' => 'text-amber-600',
            'icon_shell_classes' => 'bg-amber-100 text-amber-700',
            'target' => 'body',
            'target_label' => 'Descripción',
            'phrases' => [
                'El combo perfecto para compartir',
                'Más comida, más felicidad',
                'Hecho para disfrutar en compañía',
                'Todo lo que te gusta en un solo lugar',
                'Combos que llenan el corazón (y el estómago 😄)',
                'Ideal para cualquier momento del día',
            ],
        ],
    ];
    private const APPEARANCE_VALIDATION_FIELDS = [
        'publicMenuPromoTheme',
        'publicMenuPromoVariant',
        'publicMenuPromoBackgroundColorStart',
        'publicMenuPromoBackgroundColorEnd',
        'publicMenuPromoImageAsBackground',
        'publicMenuPromoCtaStyle',
        'publicMenuPromoContentAlignment',
        'publicMenuPromoCompositionStyle',
        'publicMenuPromoImageFit',
        'publicMenuPromoDecorationStyle',
    ];

    public Restaurant $restaurant;
    public ?int $selectedPromotionId = null;
    public string $publicMenuPromoBadge = '';
    public string $publicMenuPromoTitle = '';
    public string $publicMenuPromoBody = '';
    public string $publicMenuPromoStartsAt = '';
    public string $publicMenuPromoEndsAt = '';
    public string $publicMenuPromoTheme = 'emerald';
    public string $publicMenuPromoVariant = 'spotlight';
    public string $publicMenuPromoDisplayMode = 'inline';
    public string $publicMenuPromoBackgroundColorStart = '#ffffff';
    public string $publicMenuPromoBackgroundColorEnd = '#dcedfb';
    public string $selectedAppearancePreset = '';
    public string $publicMenuPromoCategoryId = '';
    public string $publicMenuPromoCtaLabel = '';
    public string $publicMenuPromoCtaUrl = '';
    public string $publicMenuPromoCtaStyle = 'solid';
    public string $publicMenuPromoContentAlignment = 'left';
    public string $publicMenuPromoCompositionStyle = 'editorial';
    public string $publicMenuPromoOpportunityPrimaryIcon = 'percent';
    public string $publicMenuPromoOpportunityPrimaryLabel = 'Oferta';
    public string $publicMenuPromoOpportunityPrimaryValue = '';
    public string $publicMenuPromoOpportunityPrimaryCustomIconShape = 'rounded';
    public string $publicMenuPromoOpportunityPrimaryGalleryPath = '';
    public string $publicMenuPromoOpportunitySecondaryIcon = 'clock';
    public string $publicMenuPromoOpportunitySecondaryLabel = 'Oportunidad';
    public string $publicMenuPromoOpportunitySecondaryValue = '';
    public string $publicMenuPromoOpportunitySecondaryCustomIconShape = 'rounded';
    public string $publicMenuPromoOpportunitySecondaryGalleryPath = '';
    public bool $removeOpportunityPrimaryCustomIcon = false;
    public bool $removeOpportunitySecondaryCustomIcon = false;
    public string $publicMenuPromoImageFit = 'cover';
    public string $publicMenuPromoDecorationStyle = 'none';
    public bool $publicMenuPromoImageAsBackground = false;
    public string $publicMenuPromoImageFrame = 'landscape';
    public bool $publicMenuPromoImageOnly = false;
    public bool $publicMenuPromoIsActive = true;
    public bool $operationalPromoEnabled = false;
    public string $operationalPromoName = '';
    public bool $operationalPromoIsActive = true;
    public string $operationalPromoMechanic = OrderPromotion::MECHANIC_DISCOUNT;
    public string $operationalPromoScopeType = OrderPromotion::SCOPE_ORDER;
    public string $operationalPromoCategoryId = '';
    public string $operationalPromoProductId = '';
    public string $operationalPromoDiscountType = OrderDiscount::TYPE_PERCENTAGE;
    public string $operationalPromoDiscountValue = '';
    public string $operationalPromoTriggerQuantity = '';
    public string $operationalPromoChargedQuantity = '';
    public string $operationalPromoMinimumSubtotal = '';
    public string $operationalPromoStartTime = '';
    public string $operationalPromoEndTime = '';
    public string $operationalPromoStartsAt = '';
    public string $operationalPromoEndsAt = '';
    public bool $removePromoImage = false;
    public ?int $promoImageWidth = null;
    public ?int $promoImageHeight = null;
    public ?string $promoImageRecommendation = null;
    public ?string $promoImageWarning = null;
    public $promoImage;
    public $publicMenuPromoOpportunityPrimaryUpload;
    public $publicMenuPromoOpportunitySecondaryUpload;

    public function mount(Restaurant $restaurant): void
    {
        $this->restaurant = $restaurant;
        $this->ensureActiveRestaurantContext();
        $firstPromotionId = $this->restaurant->promotions()->ordered()->value('id');

        if ($firstPromotionId) {
            $this->editPromotion($firstPromotionId);
            return;
        }

        $this->startCreatingPromotion();
    }

    public function save(): void
    {
        $this->ensureActiveRestaurantContext();

        $availableGalleryPaths = $this->availableOpportunityIconGalleryPaths();

        $validated = $this->validate([
            'publicMenuPromoBadge' => ['nullable', 'string', 'max:60'],
            'publicMenuPromoTitle' => ['nullable', 'string', 'max:255'],
            'publicMenuPromoBody' => ['nullable', 'string', 'max:1000'],
            'publicMenuPromoStartsAt' => ['nullable', 'date'],
            'publicMenuPromoEndsAt' => ['nullable', 'date', 'after_or_equal:publicMenuPromoStartsAt'],
            'publicMenuPromoTheme' => ['required', 'string', Rule::in(PublicMenuPromotion::THEMES)],
            'publicMenuPromoVariant' => ['required', 'string', Rule::in(PublicMenuPromotion::VARIANTS)],
            'publicMenuPromoDisplayMode' => ['required', 'string', Rule::in(PublicMenuPromotion::DISPLAY_MODES)],
            'publicMenuPromoBackgroundColorStart' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'publicMenuPromoBackgroundColorEnd' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'publicMenuPromoCategoryId' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('restaurant_id', $this->restaurant->id)),
            ],
            'publicMenuPromoCtaLabel' => ['nullable', 'string', 'max:80'],
            'publicMenuPromoCtaUrl' => ['nullable', 'url', 'max:500'],
            'publicMenuPromoCtaStyle' => ['required', 'string', Rule::in(PublicMenuPromotion::CTA_STYLES)],
            'publicMenuPromoContentAlignment' => ['required', 'string', Rule::in(PublicMenuPromotion::CONTENT_ALIGNMENTS)],
            'publicMenuPromoCompositionStyle' => ['required', 'string', Rule::in(PublicMenuPromotion::COMPOSITION_STYLES)],
            'publicMenuPromoOpportunityPrimaryIcon' => ['required', 'string', Rule::in(array_keys(PublicMenuPromotion::opportunityIconOptions()))],
            'publicMenuPromoOpportunityPrimaryLabel' => ['nullable', 'string', 'max:40'],
            'publicMenuPromoOpportunityPrimaryValue' => ['nullable', 'string', 'max:140'],
            'publicMenuPromoOpportunityPrimaryUpload' => ['nullable', 'image', 'max:2048'],
            'publicMenuPromoOpportunityPrimaryCustomIconShape' => ['required', 'string', Rule::in(PublicMenuPromotion::CUSTOM_ICON_SHAPES)],
            'publicMenuPromoOpportunityPrimaryGalleryPath' => ['nullable', 'string', Rule::in(['', ...$availableGalleryPaths])],
            'removeOpportunityPrimaryCustomIcon' => ['boolean'],
            'publicMenuPromoOpportunitySecondaryIcon' => ['required', 'string', Rule::in(array_keys(PublicMenuPromotion::opportunityIconOptions()))],
            'publicMenuPromoOpportunitySecondaryLabel' => ['nullable', 'string', 'max:40'],
            'publicMenuPromoOpportunitySecondaryValue' => ['nullable', 'string', 'max:140'],
            'publicMenuPromoOpportunitySecondaryUpload' => ['nullable', 'image', 'max:2048'],
            'publicMenuPromoOpportunitySecondaryCustomIconShape' => ['required', 'string', Rule::in(PublicMenuPromotion::CUSTOM_ICON_SHAPES)],
            'publicMenuPromoOpportunitySecondaryGalleryPath' => ['nullable', 'string', Rule::in(['', ...$availableGalleryPaths])],
            'removeOpportunitySecondaryCustomIcon' => ['boolean'],
            'publicMenuPromoImageFit' => ['required', 'string', Rule::in(PublicMenuPromotion::IMAGE_FITS)],
            'publicMenuPromoDecorationStyle' => ['required', 'string', Rule::in(PublicMenuPromotion::DECORATION_STYLES)],
            'publicMenuPromoImageAsBackground' => ['boolean'],
            'publicMenuPromoImageFrame' => ['required', 'string', Rule::in(PublicMenuPromotion::IMAGE_FRAMES)],
            'publicMenuPromoImageOnly' => ['boolean'],
            'publicMenuPromoIsActive' => ['boolean'],
            'operationalPromoEnabled' => ['boolean'],
            'operationalPromoName' => ['nullable', 'required_if:operationalPromoEnabled,true', 'string', 'max:120'],
            'operationalPromoIsActive' => ['boolean'],
            'operationalPromoMechanic' => ['nullable', 'required_if:operationalPromoEnabled,true', 'string', Rule::in(OrderPromotion::MECHANICS)],
            'operationalPromoScopeType' => [
                'nullable',
                'required_if:operationalPromoEnabled,true',
                'string',
                Rule::in(OrderPromotion::SCOPE_TYPES),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (
                        $this->operationalPromoEnabled
                        && $this->operationalPromoMechanic === OrderPromotion::MECHANIC_BUY_X_PAY_Y
                        && $value !== OrderPromotion::SCOPE_PRODUCT
                    ) {
                        $fail('La mecánica lleva X, paga Y por ahora solo está disponible para un producto específico.');
                    }
                },
            ],
            'operationalPromoCategoryId' => [
                'nullable',
                Rule::requiredIf(fn () => $this->operationalPromoEnabled && $this->operationalPromoScopeType === OrderPromotion::SCOPE_CATEGORY),
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('restaurant_id', $this->restaurant->id)),
            ],
            'operationalPromoProductId' => [
                'nullable',
                Rule::requiredIf(fn () => $this->operationalPromoEnabled && $this->operationalPromoScopeType === OrderPromotion::SCOPE_PRODUCT),
                'integer',
                Rule::exists('products', 'id')->where(function ($query) {
                    $query->whereIn('category_id', $this->restaurant->categories()->select('id'));
                }),
            ],
            'operationalPromoDiscountType' => [
                'nullable',
                Rule::requiredIf(fn () => $this->operationalPromoEnabled && $this->operationalPromoMechanic === OrderPromotion::MECHANIC_DISCOUNT),
                'string',
                Rule::in(OrderDiscount::TYPES),
            ],
            'operationalPromoDiscountValue' => [
                'nullable',
                Rule::requiredIf(fn () => $this->operationalPromoEnabled && $this->operationalPromoMechanic === OrderPromotion::MECHANIC_DISCOUNT),
                'numeric',
                'min:0.01',
            ],
            'operationalPromoTriggerQuantity' => [
                'nullable',
                Rule::requiredIf(fn () => $this->operationalPromoEnabled && $this->operationalPromoMechanic === OrderPromotion::MECHANIC_BUY_X_PAY_Y),
                'integer',
                'min:2',
                'max:99',
            ],
            'operationalPromoChargedQuantity' => [
                'nullable',
                Rule::requiredIf(fn () => $this->operationalPromoEnabled && $this->operationalPromoMechanic === OrderPromotion::MECHANIC_BUY_X_PAY_Y),
                'integer',
                'min:1',
                'max:98',
                'lt:operationalPromoTriggerQuantity',
            ],
            'operationalPromoMinimumSubtotal' => ['nullable', 'numeric', 'min:0'],
            'operationalPromoStartTime' => ['nullable', 'date_format:H:i'],
            'operationalPromoEndTime' => ['nullable', 'date_format:H:i'],
            'operationalPromoStartsAt' => ['nullable', 'date'],
            'operationalPromoEndsAt' => ['nullable', 'date', 'after_or_equal:operationalPromoStartsAt'],
            'promoImage' => ['nullable', 'image', 'max:4096'],
            'removePromoImage' => ['boolean'],
        ]);

        $isImageOnly = (bool) $validated['publicMenuPromoImageOnly'];

        $wasEditing = $this->selectedPromotionId !== null;

        $promotion = $this->selectedPromotionId
            ? $this->restaurant->promotions()->findOrFail($this->selectedPromotionId)
            : new PublicMenuPromotion([
                'restaurant_id' => $this->restaurant->id,
            ]);
        $originalPrimaryCustomIconPath = $promotion->opportunity_primary_custom_icon_path;
        $originalSecondaryCustomIconPath = $promotion->opportunity_secondary_custom_icon_path;
        $selectedPrimaryGalleryPath = $this->normalizeOpportunityGalleryPath($validated['publicMenuPromoOpportunityPrimaryGalleryPath'] ?? '', $availableGalleryPaths);
        $selectedSecondaryGalleryPath = $this->normalizeOpportunityGalleryPath($validated['publicMenuPromoOpportunitySecondaryGalleryPath'] ?? '', $availableGalleryPaths);

        $lockedCarouselKind = $this->resolveCarouselConstraint($promotion->id)['kind'] ?? null;
        $requestedCarouselKind = $this->resolveCarouselKind([
            'image_only' => $isImageOnly,
            'image_frame' => $validated['publicMenuPromoImageFrame'],
        ]);

        if ($lockedCarouselKind !== null && $lockedCarouselKind !== $requestedCarouselKind) {
            $this->addError('publicMenuPromoImageFrame', sprintf(
                'Este carrusel ya está configurado como %s. Todas las promociones de ese bloque deben mantener el mismo formato.',
                $this->describeCarouselKind($lockedCarouselKind),
            ));

            if ($lockedCarouselKind === 'standard') {
                $this->addError('publicMenuPromoImageOnly', 'Este bloque ya contiene promociones completas. No se puede mezclar con promociones de solo imagen.');
            }

            return;
        }

        $data = [
            'category_id' => $validated['publicMenuPromoDisplayMode'] === 'category' && ($validated['publicMenuPromoCategoryId'] ?? '') !== ''
                ? (int) $validated['publicMenuPromoCategoryId']
                : null,
            'badge' => ! $isImageOnly && $validated['publicMenuPromoBadge'] !== '' ? $validated['publicMenuPromoBadge'] : null,
            'title' => ! $isImageOnly && $validated['publicMenuPromoTitle'] !== '' ? $validated['publicMenuPromoTitle'] : null,
            'body' => ! $isImageOnly && $validated['publicMenuPromoBody'] !== '' ? $validated['publicMenuPromoBody'] : null,
            'starts_at' => $validated['publicMenuPromoStartsAt'] !== '' ? $validated['publicMenuPromoStartsAt'] : null,
            'ends_at' => $validated['publicMenuPromoEndsAt'] !== '' ? $validated['publicMenuPromoEndsAt'] : null,
            'theme' => $validated['publicMenuPromoTheme'],
            'layout_variant' => $validated['publicMenuPromoVariant'],
            'display_mode' => $validated['publicMenuPromoDisplayMode'],
            'background_color_start' => PublicMenuPromotion::normalizeHexColor($validated['publicMenuPromoBackgroundColorStart'], PublicMenuPromotion::themeBackgroundDefaults($validated['publicMenuPromoTheme'])['start']),
            'background_color_end' => PublicMenuPromotion::normalizeHexColor($validated['publicMenuPromoBackgroundColorEnd'], PublicMenuPromotion::themeBackgroundDefaults($validated['publicMenuPromoTheme'])['end']),
            'cta_label' => ! $isImageOnly && $validated['publicMenuPromoCtaLabel'] !== '' ? $validated['publicMenuPromoCtaLabel'] : null,
            'cta_url' => ! $isImageOnly && $validated['publicMenuPromoCtaUrl'] !== '' ? $validated['publicMenuPromoCtaUrl'] : null,
            'cta_style' => $validated['publicMenuPromoCtaStyle'],
            'content_alignment' => $validated['publicMenuPromoContentAlignment'],
            'composition_style' => $validated['publicMenuPromoCompositionStyle'],
            'opportunity_primary_icon' => ! $isImageOnly ? $validated['publicMenuPromoOpportunityPrimaryIcon'] : null,
            'opportunity_primary_label' => ! $isImageOnly && $validated['publicMenuPromoOpportunityPrimaryLabel'] !== '' ? $validated['publicMenuPromoOpportunityPrimaryLabel'] : null,
            'opportunity_primary_value' => ! $isImageOnly && $validated['publicMenuPromoOpportunityPrimaryValue'] !== '' ? $validated['publicMenuPromoOpportunityPrimaryValue'] : null,
            'opportunity_primary_custom_icon_path' => $promotion->opportunity_primary_custom_icon_path,
            'opportunity_primary_custom_icon_shape' => ! $isImageOnly ? $validated['publicMenuPromoOpportunityPrimaryCustomIconShape'] : 'rounded',
            'opportunity_secondary_icon' => ! $isImageOnly ? $validated['publicMenuPromoOpportunitySecondaryIcon'] : null,
            'opportunity_secondary_label' => ! $isImageOnly && $validated['publicMenuPromoOpportunitySecondaryLabel'] !== '' ? $validated['publicMenuPromoOpportunitySecondaryLabel'] : null,
            'opportunity_secondary_value' => ! $isImageOnly && $validated['publicMenuPromoOpportunitySecondaryValue'] !== '' ? $validated['publicMenuPromoOpportunitySecondaryValue'] : null,
            'opportunity_secondary_custom_icon_path' => $promotion->opportunity_secondary_custom_icon_path,
            'opportunity_secondary_custom_icon_shape' => ! $isImageOnly ? $validated['publicMenuPromoOpportunitySecondaryCustomIconShape'] : 'rounded',
            'image_fit' => $validated['publicMenuPromoImageFit'],
            'decoration_style' => $validated['publicMenuPromoDecorationStyle'],
            'image_as_background' => ! $isImageOnly && (bool) $validated['publicMenuPromoImageAsBackground'],
            'image_frame' => $validated['publicMenuPromoImageFrame'],
            'image_only' => $isImageOnly,
            'is_active' => (bool) $validated['publicMenuPromoIsActive'],
        ];

        if ($validated['removePromoImage'] && $promotion->image_path) {
            Storage::disk('public')->delete($promotion->image_path);
            $data['image_path'] = null;
        }

        if ($validated['removeOpportunityPrimaryCustomIcon'] && $promotion->opportunity_primary_custom_icon_path) {
            $data['opportunity_primary_custom_icon_path'] = null;
        } elseif ($selectedPrimaryGalleryPath) {
            $data['opportunity_primary_custom_icon_path'] = $selectedPrimaryGalleryPath;
        }

        if ($validated['removeOpportunitySecondaryCustomIcon'] && $promotion->opportunity_secondary_custom_icon_path) {
            $data['opportunity_secondary_custom_icon_path'] = null;
        } elseif ($selectedSecondaryGalleryPath) {
            $data['opportunity_secondary_custom_icon_path'] = $selectedSecondaryGalleryPath;
        }

        if ($this->promoImage) {
            if ($promotion->image_path) {
                Storage::disk('public')->delete($promotion->image_path);
            }

            $data['image_path'] = $this->promoImage->store('restaurants/promotions', 'public');
        }

        if ($this->publicMenuPromoOpportunityPrimaryUpload) {
            $data['opportunity_primary_custom_icon_path'] = $this->storeStandardizedOpportunityIcon($this->publicMenuPromoOpportunityPrimaryUpload);
        }

        if ($this->publicMenuPromoOpportunitySecondaryUpload) {
            $data['opportunity_secondary_custom_icon_path'] = $this->storeStandardizedOpportunityIcon($this->publicMenuPromoOpportunitySecondaryUpload);
        }

        $persistOperationalPromotion = function (PublicMenuPromotion $savedPromotion) use ($validated): void {
            if ((bool) ($validated['operationalPromoEnabled'] ?? false)) {
                $operationalPromotion = $savedPromotion->operationalPromotion ?: new OrderPromotion([
                    'restaurant_id' => $savedPromotion->restaurant_id,
                ]);

                $operationalPromotion->fill([
                    'name' => trim((string) $validated['operationalPromoName']),
                    'is_active' => (bool) ($validated['operationalPromoIsActive'] ?? true),
                    'promotion_mechanic' => $validated['operationalPromoMechanic'],
                    'scope_type' => $validated['operationalPromoScopeType'],
                    'category_id' => $validated['operationalPromoScopeType'] === OrderPromotion::SCOPE_CATEGORY && ($validated['operationalPromoCategoryId'] ?? '') !== ''
                        ? (int) $validated['operationalPromoCategoryId']
                        : null,
                    'product_id' => $validated['operationalPromoScopeType'] === OrderPromotion::SCOPE_PRODUCT && ($validated['operationalPromoProductId'] ?? '') !== ''
                        ? (int) $validated['operationalPromoProductId']
                        : null,
                    'discount_type' => $validated['operationalPromoMechanic'] === OrderPromotion::MECHANIC_DISCOUNT
                        ? $validated['operationalPromoDiscountType']
                        : OrderDiscount::TYPE_FIXED,
                    'discount_value' => $validated['operationalPromoMechanic'] === OrderPromotion::MECHANIC_DISCOUNT
                        ? round((float) $validated['operationalPromoDiscountValue'], 2)
                        : 0,
                    'trigger_quantity' => $validated['operationalPromoMechanic'] === OrderPromotion::MECHANIC_BUY_X_PAY_Y
                        ? (int) $validated['operationalPromoTriggerQuantity']
                        : null,
                    'charged_quantity' => $validated['operationalPromoMechanic'] === OrderPromotion::MECHANIC_BUY_X_PAY_Y
                        ? (int) $validated['operationalPromoChargedQuantity']
                        : null,
                    'minimum_order_subtotal' => round((float) ($validated['operationalPromoMinimumSubtotal'] !== '' ? $validated['operationalPromoMinimumSubtotal'] : 0), 2),
                    'start_time' => $validated['operationalPromoStartTime'] !== '' ? $validated['operationalPromoStartTime'].':00' : null,
                    'end_time' => $validated['operationalPromoEndTime'] !== '' ? $validated['operationalPromoEndTime'].':00' : null,
                    'starts_at' => $validated['operationalPromoStartsAt'] !== '' ? $validated['operationalPromoStartsAt'].' 00:00:00' : null,
                    'ends_at' => $validated['operationalPromoEndsAt'] !== '' ? $validated['operationalPromoEndsAt'].' 23:59:59' : null,
                ]);
                $operationalPromotion->restaurant()->associate($this->restaurant);
                $operationalPromotion->publicPromotion()->associate($savedPromotion);
                $operationalPromotion->save();

                return;
            }

            if ($savedPromotion->operationalPromotion) {
                $savedPromotion->operationalPromotion->delete();
            }
        };

        if ($wasEditing) {
            $promotion->fill($data);
            $promotion->restaurant()->associate($this->restaurant);
            $promotion->save();
            $persistOperationalPromotion($promotion);
        } else {
            DB::transaction(function () use (&$promotion, $data, $persistOperationalPromotion): void {
                $restaurant = Restaurant::query()
                    ->whereKey($this->restaurant->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $nextSortOrder = ((int) PublicMenuPromotion::query()
                    ->where('restaurant_id', $restaurant->id)
                    ->max('sort_order')) + 1;

                $promotion->fill([
                    ...$data,
                    'sort_order' => $nextSortOrder,
                ]);
                $promotion->restaurant()->associate($restaurant);
                $promotion->save();

                $persistOperationalPromotion($promotion);
            });
        }

        $this->deleteOpportunityIconIfOrphaned($originalPrimaryCustomIconPath);
        $this->deleteOpportunityIconIfOrphaned($originalSecondaryCustomIconPath);

        $this->restaurant->refresh();
        $this->editPromotion($promotion->id);

        $this->dispatch('notify', type: 'success', message: $wasEditing ? 'Promoción actualizada.' : 'Promoción creada.');
    }

    public function startCreatingPromotion(): void
    {
        $this->selectedPromotionId = null;
        $this->publicMenuPromoBadge = '';
        $this->publicMenuPromoTitle = '';
        $this->publicMenuPromoBody = '';
        $this->publicMenuPromoStartsAt = '';
        $this->publicMenuPromoEndsAt = '';
        $this->publicMenuPromoDisplayMode = PublicMenuPromotion::DISPLAY_MODES[0];
        $this->applyDefaultAppearanceState();
        $this->publicMenuPromoCategoryId = '';
        $this->publicMenuPromoCtaLabel = '';
        $this->publicMenuPromoCtaUrl = '';
        $this->publicMenuPromoOpportunityPrimaryIcon = 'percent';
        $this->publicMenuPromoOpportunityPrimaryLabel = 'Oferta';
        $this->publicMenuPromoOpportunityPrimaryValue = '';
        $this->publicMenuPromoOpportunityPrimaryCustomIconShape = 'rounded';
        $this->publicMenuPromoOpportunityPrimaryGalleryPath = '';
        $this->publicMenuPromoOpportunitySecondaryIcon = 'clock';
        $this->publicMenuPromoOpportunitySecondaryLabel = 'Oportunidad';
        $this->publicMenuPromoOpportunitySecondaryValue = '';
        $this->publicMenuPromoOpportunitySecondaryCustomIconShape = 'rounded';
        $this->publicMenuPromoOpportunitySecondaryGalleryPath = '';
        $this->removeOpportunityPrimaryCustomIcon = false;
        $this->removeOpportunitySecondaryCustomIcon = false;
        $this->publicMenuPromoImageFrame = PublicMenuPromotion::IMAGE_FRAMES[0];
        $this->publicMenuPromoImageOnly = false;
        $this->publicMenuPromoIsActive = true;
        $this->operationalPromoEnabled = false;
        $this->operationalPromoName = '';
        $this->operationalPromoIsActive = true;
        $this->operationalPromoMechanic = OrderPromotion::MECHANIC_DISCOUNT;
        $this->operationalPromoScopeType = OrderPromotion::SCOPE_ORDER;
        $this->operationalPromoCategoryId = '';
        $this->operationalPromoProductId = '';
        $this->operationalPromoDiscountType = OrderDiscount::TYPE_PERCENTAGE;
        $this->operationalPromoDiscountValue = '';
        $this->operationalPromoTriggerQuantity = '';
        $this->operationalPromoChargedQuantity = '';
        $this->operationalPromoMinimumSubtotal = '';
        $this->operationalPromoStartTime = '';
        $this->operationalPromoEndTime = '';
        $this->operationalPromoStartsAt = '';
        $this->operationalPromoEndsAt = '';
        $this->removePromoImage = false;
        $this->promoImage = null;
        $this->publicMenuPromoOpportunityPrimaryUpload = null;
        $this->publicMenuPromoOpportunitySecondaryUpload = null;
        $this->applyCarouselConstraintDefaults();
        $this->refreshPromoImageDiagnostics();
        $this->resetValidation();
    }

    public function editPromotion(int $promotionId): void
    {
        $this->ensureActiveRestaurantContext();

        $promotion = $this->restaurant->promotions()->findOrFail($promotionId);

        $this->selectedPromotionId = $promotion->id;
        $this->publicMenuPromoBadge = $promotion->badge ?? '';
        $this->publicMenuPromoTitle = $promotion->title ?? '';
        $this->publicMenuPromoBody = $promotion->body ?? '';
        $this->publicMenuPromoStartsAt = $promotion->starts_at?->format('Y-m-d') ?? '';
        $this->publicMenuPromoEndsAt = $promotion->ends_at?->format('Y-m-d') ?? '';
        $this->publicMenuPromoDisplayMode = $promotion->display_mode ?: PublicMenuPromotion::DISPLAY_MODES[0];
        $this->publicMenuPromoCtaStyle = $promotion->cta_style ?: PublicMenuPromotion::CTA_STYLES[0];
        $this->publicMenuPromoContentAlignment = $promotion->content_alignment ?: PublicMenuPromotion::CONTENT_ALIGNMENTS[0];
        $this->publicMenuPromoCompositionStyle = $promotion->composition_style ?: PublicMenuPromotion::COMPOSITION_STYLES[0];
        $this->publicMenuPromoImageFit = $promotion->image_fit ?: PublicMenuPromotion::IMAGE_FITS[0];
        $this->publicMenuPromoDecorationStyle = $promotion->decoration_style ?: PublicMenuPromotion::DECORATION_STYLES[0];
        $this->setAppearanceState(
            $promotion->theme ?: PublicMenuPromotion::THEMES[0],
            $promotion->layout_variant ?: PublicMenuPromotion::VARIANTS[0],
            $promotion->resolved_background_color_start,
            $promotion->resolved_background_color_end,
            (bool) $promotion->image_as_background,
            false,
        );
        $this->syncSelectedAppearancePreset();
        $this->publicMenuPromoCategoryId = $promotion->category_id ? (string) $promotion->category_id : '';
        $this->publicMenuPromoCtaLabel = $promotion->cta_label ?? '';
        $this->publicMenuPromoCtaUrl = $promotion->cta_url ?? '';
        $this->publicMenuPromoOpportunityPrimaryIcon = $promotion->opportunity_primary_icon ?: 'percent';
        $this->publicMenuPromoOpportunityPrimaryLabel = $promotion->opportunity_primary_label ?: 'Oferta';
        $this->publicMenuPromoOpportunityPrimaryValue = $promotion->opportunity_primary_value ?? '';
        $this->publicMenuPromoOpportunityPrimaryCustomIconShape = $promotion->opportunity_primary_custom_icon_shape ?: 'rounded';
        $this->publicMenuPromoOpportunityPrimaryGalleryPath = $promotion->opportunity_primary_custom_icon_path ?? '';
        $this->publicMenuPromoOpportunitySecondaryIcon = $promotion->opportunity_secondary_icon ?: 'clock';
        $this->publicMenuPromoOpportunitySecondaryLabel = $promotion->opportunity_secondary_label ?: 'Oportunidad';
        $this->publicMenuPromoOpportunitySecondaryValue = $promotion->opportunity_secondary_value ?? '';
        $this->publicMenuPromoOpportunitySecondaryCustomIconShape = $promotion->opportunity_secondary_custom_icon_shape ?: 'rounded';
        $this->publicMenuPromoOpportunitySecondaryGalleryPath = $promotion->opportunity_secondary_custom_icon_path ?? '';
        $this->publicMenuPromoImageFrame = $promotion->image_frame ?: PublicMenuPromotion::IMAGE_FRAMES[0];
        $this->publicMenuPromoImageOnly = (bool) $promotion->image_only;
        $this->publicMenuPromoIsActive = $promotion->is_active;
        $operationalPromotion = $promotion->operationalPromotion;
        $this->operationalPromoEnabled = $operationalPromotion !== null;
        $this->operationalPromoName = $operationalPromotion?->name ?? '';
        $this->operationalPromoIsActive = $operationalPromotion?->is_active ?? true;
        $this->operationalPromoMechanic = $operationalPromotion?->promotion_mechanic ?? OrderPromotion::MECHANIC_DISCOUNT;
        $this->operationalPromoScopeType = $operationalPromotion?->scope_type ?? OrderPromotion::SCOPE_ORDER;
        $this->operationalPromoCategoryId = $operationalPromotion?->category_id ? (string) $operationalPromotion->category_id : '';
        $this->operationalPromoProductId = $operationalPromotion?->product_id ? (string) $operationalPromotion->product_id : '';
        $this->operationalPromoDiscountType = $operationalPromotion?->discount_type ?? OrderDiscount::TYPE_PERCENTAGE;
        $this->operationalPromoDiscountValue = $operationalPromotion && $operationalPromotion->promotion_mechanic === OrderPromotion::MECHANIC_DISCOUNT
            ? number_format((float) $operationalPromotion->discount_value, 2, '.', '')
            : '';
        $this->operationalPromoTriggerQuantity = $operationalPromotion?->trigger_quantity ? (string) $operationalPromotion->trigger_quantity : '';
        $this->operationalPromoChargedQuantity = $operationalPromotion?->charged_quantity ? (string) $operationalPromotion->charged_quantity : '';
        $this->operationalPromoMinimumSubtotal = $operationalPromotion && (float) $operationalPromotion->minimum_order_subtotal > 0
            ? number_format((float) $operationalPromotion->minimum_order_subtotal, 2, '.', '')
            : '';
        $this->operationalPromoStartTime = $operationalPromotion?->start_time ? substr((string) $operationalPromotion->start_time, 0, 5) : '';
        $this->operationalPromoEndTime = $operationalPromotion?->end_time ? substr((string) $operationalPromotion->end_time, 0, 5) : '';
        $this->operationalPromoStartsAt = $operationalPromotion?->starts_at?->format('Y-m-d') ?? '';
        $this->operationalPromoEndsAt = $operationalPromotion?->ends_at?->format('Y-m-d') ?? '';
        $this->removeOpportunityPrimaryCustomIcon = false;
        $this->removeOpportunitySecondaryCustomIcon = false;
        $this->removePromoImage = false;
        $this->promoImage = null;
        $this->publicMenuPromoOpportunityPrimaryUpload = null;
        $this->publicMenuPromoOpportunitySecondaryUpload = null;
        $this->refreshPromoImageDiagnostics();
        $this->resetValidation();
    }

    public function updatedPromoImage(): void
    {
        $this->refreshPromoImageDiagnostics();
    }

    public function updatedRemovePromoImage(): void
    {
        $this->refreshPromoImageDiagnostics();
    }

    public function updatedPublicMenuPromoImageFrame(): void
    {
        $this->refreshPromoImageDiagnostics();
    }

    public function updatedPublicMenuPromoDisplayMode(): void
    {
        if ($this->publicMenuPromoDisplayMode !== 'category') {
            $this->publicMenuPromoCategoryId = '';
        }

        $this->applyCarouselConstraintDefaults();
        $this->refreshPromoImageDiagnostics();
    }

    public function updatedPublicMenuPromoCategoryId(): void
    {
        $this->applyCarouselConstraintDefaults();
        $this->refreshPromoImageDiagnostics();
    }

    public function updatedOperationalPromoScopeType(string $value): void
    {
        if ($value !== OrderPromotion::SCOPE_CATEGORY) {
            $this->operationalPromoCategoryId = '';
        }

        if ($value !== OrderPromotion::SCOPE_PRODUCT) {
            $this->operationalPromoProductId = '';
        }
    }

    public function updatedOperationalPromoMechanic(string $value): void
    {
        if ($value === OrderPromotion::MECHANIC_BUY_X_PAY_Y) {
            $this->operationalPromoScopeType = OrderPromotion::SCOPE_PRODUCT;
            $this->operationalPromoCategoryId = '';
            $this->operationalPromoDiscountType = OrderDiscount::TYPE_FIXED;
            $this->operationalPromoDiscountValue = '';

            return;
        }

        $this->operationalPromoTriggerQuantity = '';
        $this->operationalPromoChargedQuantity = '';
    }

    public function updatedPublicMenuPromoImageOnly(): void
    {
        $this->syncSelectedAppearancePreset();
        $this->refreshPromoImageDiagnostics();
    }

    public function updatedPublicMenuPromoVariant(): void
    {
        $this->syncSelectedAppearancePreset();
        $this->refreshPromoImageDiagnostics();
    }

    public function updatedPublicMenuPromoTheme(string $value): void
    {
        $defaults = PublicMenuPromotion::themeBackgroundDefaults($value);

        $this->setAppearanceState(
            $value,
            $this->publicMenuPromoVariant,
            $defaults['start'],
            $defaults['end'],
            $this->publicMenuPromoImageAsBackground,
        );
    }

    public function updatedPublicMenuPromoBackgroundColorStart(): void
    {
        $this->syncSelectedAppearancePreset();
    }

    public function updatedPublicMenuPromoBackgroundColorEnd(): void
    {
        $this->syncSelectedAppearancePreset();
    }

    public function updatedPublicMenuPromoCtaStyle(): void
    {
        $this->syncSelectedAppearancePreset();
    }

    public function updatedPublicMenuPromoContentAlignment(): void
    {
        $this->syncSelectedAppearancePreset();
    }

    public function updatedPublicMenuPromoCompositionStyle(): void
    {
        $this->syncSelectedAppearancePreset();
    }

    public function updatedPublicMenuPromoImageFit(): void
    {
        $this->syncSelectedAppearancePreset();
    }

    public function updatedPublicMenuPromoDecorationStyle(): void
    {
        $this->syncSelectedAppearancePreset();
    }

    public function updatedSelectedAppearancePreset(string $presetKey): void
    {
        $this->applyAppearancePresetValues($presetKey);
    }

    public function applyPhraseSuggestion(string $groupKey, int $phraseIndex): void
    {
        $group = self::PHRASE_LIBRARY[$groupKey] ?? null;

        if (! $group) {
            return;
        }

        $phrase = $group['phrases'][$phraseIndex] ?? null;

        if (! is_string($phrase) || $phrase === '') {
            return;
        }

        $target = $group['target'] ?? 'body';

        if ($target === 'cta') {
            if (str_contains($this->publicMenuPromoCtaLabel, $phrase)) {
                return;
            }

            $this->publicMenuPromoCtaLabel = $this->publicMenuPromoCtaLabel === ''
                ? $phrase
                : trim($this->publicMenuPromoCtaLabel.' · '.$phrase);

            return;
        }

        if (str_contains($this->publicMenuPromoBody, $phrase)) {
            return;
        }

        $this->publicMenuPromoBody = $this->publicMenuPromoBody === ''
            ? $phrase
            : trim($this->publicMenuPromoBody."\n".$phrase);
    }

    public function resetPromotionAppearance(): void
    {
        $this->applyDefaultAppearanceState(false);
        $this->selectedAppearancePreset = '';
        $this->resetValidation(self::APPEARANCE_VALIDATION_FIELDS);

        $this->dispatch('promotion-appearance-preset-applied');
    }

    public function applyPromotionAppearancePreset(string $presetKey): void
    {
        $this->selectedAppearancePreset = $presetKey;
        $this->applyAppearancePresetValues($presetKey);
    }

    public function deletePromotion(int $promotionId): void
    {
        $this->ensureActiveRestaurantContext();

        $promotion = $this->restaurant->promotions()->findOrFail($promotionId);
        $primaryCustomIconPath = $promotion->opportunity_primary_custom_icon_path;
        $secondaryCustomIconPath = $promotion->opportunity_secondary_custom_icon_path;

        if ($promotion->image_path) {
            Storage::disk('public')->delete($promotion->image_path);
        }

        $promotion->delete();
        $this->deleteOpportunityIconIfOrphaned($primaryCustomIconPath);
        $this->deleteOpportunityIconIfOrphaned($secondaryCustomIconPath);
        $this->restaurant->refresh();

        $nextPromotionId = $this->restaurant->promotions()->ordered()->value('id');

        if ($nextPromotionId) {
            $this->editPromotion($nextPromotionId);
        } else {
            $this->startCreatingPromotion();
        }

        $this->dispatch('notify', type: 'success', message: 'Promoción eliminada.');
    }

    public function movePromotionUp(int $promotionId): void
    {
        $this->ensureActiveRestaurantContext();

        DB::transaction(function () use ($promotionId): void {
            $promotion = $this->restaurant->promotions()
                ->whereKey($promotionId)
                ->lockForUpdate()
                ->firstOrFail();

            $previous = $this->restaurant->promotions()
                ->where('sort_order', '<', $promotion->sort_order)
                ->orderByDesc('sort_order')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (! $previous) {
                return;
            }

            $currentOrder = (int) $promotion->sort_order;
            $promotion->update(['sort_order' => $previous->sort_order]);
            $previous->update(['sort_order' => $currentOrder]);
        });

        $this->restaurant->refresh();
    }

    public function movePromotionDown(int $promotionId): void
    {
        $this->ensureActiveRestaurantContext();

        DB::transaction(function () use ($promotionId): void {
            $promotion = $this->restaurant->promotions()
                ->whereKey($promotionId)
                ->lockForUpdate()
                ->firstOrFail();

            $next = $this->restaurant->promotions()
                ->where('sort_order', '>', $promotion->sort_order)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $next) {
                return;
            }

            $currentOrder = (int) $promotion->sort_order;
            $promotion->update(['sort_order' => $next->sort_order]);
            $next->update(['sort_order' => $currentOrder]);
        });

        $this->restaurant->refresh();
    }

    public function togglePromotion(int $promotionId): void
    {
        $this->ensureActiveRestaurantContext();

        $promotion = $this->restaurant->promotions()->findOrFail($promotionId);
        $promotion->update(['is_active' => ! $promotion->is_active]);
        $this->restaurant->refresh();

        if ($this->selectedPromotionId === $promotion->id) {
            $this->editPromotion($promotion->id);
        }

        $this->dispatch('notify', type: 'success', message: 'Estado de promoción actualizado.');
    }

    public function render()
    {
        $promotions = $this->restaurant->promotions()
            ->with(['category:id,name', 'operationalPromotion.category:id,name', 'operationalPromotion.product:id,name'])
            ->ordered()
            ->get();

        return view('livewire.promotions-panel', [
            'categories' => $this->restaurant->categories()->select(['id', 'restaurant_id', 'name', 'sort_order'])->orderBy('sort_order')->get(),
            'products' => $this->restaurant->products()->select(['products.id', 'products.name', 'products.category_id'])->orderBy('products.name')->get(),
            'promotions' => $promotions,
            'promotionSummaries' => $this->buildPromotionSummaries($promotions),
            'previewPromotion' => $this->buildPreviewPromotion(),
            'previewImageUrl' => $this->resolvePreviewImageUrl($promotions),
            'hasPromotionContent' => $this->hasPreviewPromotionContent($promotions),
            'showBannerBackgroundWarning' => $this->showBannerBackgroundWarning($promotions),
            'showImageOnlyWarning' => $this->showImageOnlyWarning($promotions),
            'showCategoryTarget' => $this->publicMenuPromoDisplayMode === 'category',
            'showImageFormatTools' => $this->publicMenuPromoImageOnly,
            'previewOpportunityPrimaryIconUrl' => $this->resolvePreviewOpportunityCustomIconUrl($promotions, 'primary'),
            'previewOpportunitySecondaryIconUrl' => $this->resolvePreviewOpportunityCustomIconUrl($promotions, 'secondary'),
            'opportunityIconGallery' => $this->buildOpportunityIconGallery($promotions),
            'phraseLibrary' => self::PHRASE_LIBRARY,
            'lockedCarouselKind' => $this->resolveCarouselConstraint($this->selectedPromotionId)['kind'] ?? null,
            'supportsOpportunityIconNormalization' => $this->supportsOpportunityIconNormalization(),
            'supportsCustomBackgroundColors' => ! $this->publicMenuPromoImageOnly && ! $this->publicMenuPromoImageAsBackground,
            'flatPromotionAppearancePresets' => $this->buildFlatPromotionAppearancePresets(),
            'carouselConstraint' => $this->resolveCarouselConstraint($this->selectedPromotionId),
            'promotionOpportunityIconOptions' => PublicMenuPromotion::opportunityIconOptions(),
            'promotionOpportunityCustomIconShapeOptions' => PublicMenuPromotion::customIconShapeOptions(),
            'operationalPromotionMechanicOptions' => OrderPromotion::MECHANIC_LABELS,
            'operationalPromotionScopeOptions' => OrderPromotion::SCOPE_LABELS,
            'operationalPromotionDiscountTypeOptions' => OrderDiscount::typeOptions(),
        ]);
    }

    private function applyAppearancePresetValues(string $presetKey): void
    {
        $preset = PublicMenuPromotion::appearancePreset($presetKey);

        if (! $preset) {
            return;
        }

        $themeDefaults = PublicMenuPromotion::themeBackgroundDefaults($preset['theme']);

        $this->setAppearanceState(
            $preset['theme'],
            $this->publicMenuPromoVariant,
            PublicMenuPromotion::normalizeHexColor($preset['background_start'] ?? null, $themeDefaults['start']) ?? $themeDefaults['start'],
            PublicMenuPromotion::normalizeHexColor($preset['background_end'] ?? null, $themeDefaults['end']) ?? $themeDefaults['end'],
            $this->publicMenuPromoImageAsBackground,
            false,
        );
        $this->syncSelectedAppearancePreset();
        $this->resetValidation(self::APPEARANCE_VALIDATION_FIELDS);

        $this->dispatch('promotion-appearance-preset-applied');
    }

    private function ensureActiveRestaurantContext(): Restaurant
    {
        $activeRestaurantId = Auth::user()?->restaurant?->id;

        abort_if(! $activeRestaurantId || (int) $activeRestaurantId !== (int) $this->restaurant->id, 404);

        $restaurant = Restaurant::query()->whereKey($this->restaurant->id)->first();

        abort_if(! $restaurant, 404);

        $this->restaurant = $restaurant;

        return $this->restaurant;
    }

    private function resolveCurrentAppearancePresetKey(): string
    {
        foreach (PublicMenuPromotion::PROMOTION_APPEARANCE_PRESETS as $presetKey => $preset) {
            if (
                $this->publicMenuPromoTheme === ($preset['theme'] ?? null)
                && strcasecmp($this->publicMenuPromoBackgroundColorStart, $preset['background_start'] ?? '') === 0
                && strcasecmp($this->publicMenuPromoBackgroundColorEnd, $preset['background_end'] ?? '') === 0
            ) {
                return $presetKey;
            }
        }

        return '';
    }

    private function syncSelectedAppearancePreset(): void
    {
        $this->selectedAppearancePreset = $this->resolveCurrentAppearancePresetKey();
    }

    private function applyDefaultAppearanceState(bool $syncPreset = true): void
    {
        $defaultTheme = PublicMenuPromotion::THEMES[0];
        $defaultVariant = PublicMenuPromotion::VARIANTS[0];
        $defaults = PublicMenuPromotion::themeBackgroundDefaults($defaultTheme);
        $this->publicMenuPromoCtaStyle = PublicMenuPromotion::CTA_STYLES[0];
        $this->publicMenuPromoContentAlignment = PublicMenuPromotion::CONTENT_ALIGNMENTS[0];
        $this->publicMenuPromoCompositionStyle = PublicMenuPromotion::COMPOSITION_STYLES[0];
        $this->publicMenuPromoImageFit = PublicMenuPromotion::IMAGE_FITS[0];
        $this->publicMenuPromoDecorationStyle = PublicMenuPromotion::DECORATION_STYLES[0];

        $this->setAppearanceState(
            $defaultTheme,
            $defaultVariant,
            $defaults['start'],
            $defaults['end'],
            false,
            false,
        );

        if ($syncPreset) {
            $this->syncSelectedAppearancePreset();
        }
    }

    private function setAppearanceState(
        string $theme,
        string $variant,
        string $backgroundColorStart,
        string $backgroundColorEnd,
        bool $imageAsBackground,
        bool $syncPreset = true,
    ): void {
        $themeDefaults = PublicMenuPromotion::themeBackgroundDefaults($theme);

        $this->publicMenuPromoTheme = $theme;
        $this->publicMenuPromoVariant = $variant;
        $this->publicMenuPromoBackgroundColorStart = PublicMenuPromotion::normalizeHexColor($backgroundColorStart, $themeDefaults['start']) ?? $themeDefaults['start'];
        $this->publicMenuPromoBackgroundColorEnd = PublicMenuPromotion::normalizeHexColor($backgroundColorEnd, $themeDefaults['end']) ?? $themeDefaults['end'];
        $this->publicMenuPromoImageAsBackground = $imageAsBackground;

        if ($syncPreset) {
            $this->syncSelectedAppearancePreset();
        }
    }

    private function buildPreviewPromotion(): object
    {
        $previewPromotion = (object) [
            'badge' => $this->publicMenuPromoBadge,
            'title' => $this->publicMenuPromoTitle,
            'body' => $this->publicMenuPromoBody,
            'theme' => $this->publicMenuPromoTheme,
            'layout_variant' => $this->publicMenuPromoVariant,
            'display_mode' => $this->publicMenuPromoDisplayMode,
            'display_mode_label' => PublicMenuPromotion::displayModeLabel($this->publicMenuPromoDisplayMode),
            'background_color_start' => $this->publicMenuPromoBackgroundColorStart,
            'background_color_end' => $this->publicMenuPromoBackgroundColorEnd,
            'cta_label' => $this->publicMenuPromoCtaLabel,
            'cta_url' => $this->publicMenuPromoCtaUrl,
            'cta_style' => $this->publicMenuPromoCtaStyle,
            'content_alignment' => $this->publicMenuPromoContentAlignment,
            'composition_style' => $this->publicMenuPromoCompositionStyle,
            'opportunity_primary_icon' => $this->publicMenuPromoOpportunityPrimaryIcon,
            'opportunity_primary_label' => $this->publicMenuPromoOpportunityPrimaryLabel,
            'opportunity_primary_value' => $this->publicMenuPromoOpportunityPrimaryValue,
            'opportunity_primary_custom_icon_shape' => $this->publicMenuPromoOpportunityPrimaryCustomIconShape,
            'opportunity_secondary_icon' => $this->publicMenuPromoOpportunitySecondaryIcon,
            'opportunity_secondary_label' => $this->publicMenuPromoOpportunitySecondaryLabel,
            'opportunity_secondary_value' => $this->publicMenuPromoOpportunitySecondaryValue,
            'opportunity_secondary_custom_icon_shape' => $this->publicMenuPromoOpportunitySecondaryCustomIconShape,
            'image_fit' => $this->publicMenuPromoImageFit,
            'decoration_style' => $this->publicMenuPromoDecorationStyle,
            'image_as_background' => $this->publicMenuPromoImageAsBackground,
            'image_frame' => $this->publicMenuPromoImageFrame,
            'image_only' => $this->publicMenuPromoImageOnly,
            'schedule_label' => $this->resolvePreviewScheduleLabel(),
        ];

        return $previewPromotion;
    }

    private function resolvePreviewScheduleLabel(): ?string
    {
        if ($this->publicMenuPromoStartsAt !== '' && $this->publicMenuPromoEndsAt !== '') {
            return 'Válida del '.\Illuminate\Support\Carbon::parse($this->publicMenuPromoStartsAt)->format('d/m/Y').' al '.\Illuminate\Support\Carbon::parse($this->publicMenuPromoEndsAt)->format('d/m/Y');
        }

        if ($this->publicMenuPromoStartsAt !== '') {
            return 'Disponible desde '.\Illuminate\Support\Carbon::parse($this->publicMenuPromoStartsAt)->format('d/m/Y');
        }

        if ($this->publicMenuPromoEndsAt !== '') {
            return 'Disponible hasta '.\Illuminate\Support\Carbon::parse($this->publicMenuPromoEndsAt)->format('d/m/Y');
        }

        return null;
    }

    private function resolvePreviewImageUrl(Collection $promotions): ?string
    {
        if ($this->promoImage) {
            return $this->promoImage->temporaryUrl();
        }

        if ($this->removePromoImage || ! $this->selectedPromotionId) {
            return null;
        }

        $promotion = $promotions->firstWhere('id', $this->selectedPromotionId);

        return $promotion?->image_path ? asset('storage/'.$promotion->image_path) : null;
    }

    private function resolvePreviewOpportunityCustomIconUrl(Collection $promotions, string $slot): ?string
    {
        $uploadProperty = $slot === 'primary'
            ? 'publicMenuPromoOpportunityPrimaryUpload'
            : 'publicMenuPromoOpportunitySecondaryUpload';

        $removeProperty = $slot === 'primary'
            ? 'removeOpportunityPrimaryCustomIcon'
            : 'removeOpportunitySecondaryCustomIcon';

        $pathField = $slot === 'primary'
            ? 'opportunity_primary_custom_icon_path'
            : 'opportunity_secondary_custom_icon_path';

        if ($this->{$uploadProperty}) {
            return $this->{$uploadProperty}->temporaryUrl();
        }

        if ($this->{$removeProperty} || ! $this->selectedPromotionId) {
            return null;
        }

        $promotion = $promotions->firstWhere('id', $this->selectedPromotionId);
        $path = $promotion?->{$pathField};

        return $path ? asset('storage/'.$path) : null;
    }

    private function storeStandardizedOpportunityIcon($uploadedFile): string
    {
        if (! $this->supportsOpportunityIconNormalization()) {
            return $uploadedFile->store('restaurants/promotions/opportunity-icons', 'public');
        }

        $sourcePath = $uploadedFile->getRealPath();
        $contents = $sourcePath ? @file_get_contents($sourcePath) : false;
        $sourceImage = $contents !== false ? @imagecreatefromstring($contents) : false;

        if (! $sourceImage) {
            return $uploadedFile->store('restaurants/promotions/opportunity-icons', 'public');
        }

        $canvas = imagecreatetruecolor(self::OPPORTUNITY_ICON_SIZE, self::OPPORTUNITY_ICON_SIZE);

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);

        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefill($canvas, 0, 0, $transparent);

        $sourceWidth = imagesx($sourceImage);
        $sourceHeight = imagesy($sourceImage);
        $maxSize = self::OPPORTUNITY_ICON_SIZE - (self::OPPORTUNITY_ICON_PADDING * 2);
        $scale = min($maxSize / max($sourceWidth, 1), $maxSize / max($sourceHeight, 1));
        $targetWidth = max((int) round($sourceWidth * $scale), 1);
        $targetHeight = max((int) round($sourceHeight * $scale), 1);
        $targetX = (int) floor((self::OPPORTUNITY_ICON_SIZE - $targetWidth) / 2);
        $targetY = (int) floor((self::OPPORTUNITY_ICON_SIZE - $targetHeight) / 2);

        imagecopyresampled(
            $canvas,
            $sourceImage,
            $targetX,
            $targetY,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $sourceWidth,
            $sourceHeight,
        );

        ob_start();
        imagepng($canvas, null, 9);
        $pngBinary = ob_get_clean();

        imagedestroy($sourceImage);
        imagedestroy($canvas);

        $path = 'restaurants/promotions/opportunity-icons/'.Str::uuid().'.png';
        Storage::disk('public')->put($path, $pngBinary);

        return $path;
    }

    private function supportsOpportunityIconNormalization(): bool
    {
        return function_exists('imagecreatefromstring')
            && function_exists('imagecreatetruecolor')
            && function_exists('imagealphablending')
            && function_exists('imagesavealpha')
            && function_exists('imagecolorallocatealpha')
            && function_exists('imagefill')
            && function_exists('imagesx')
            && function_exists('imagesy')
            && function_exists('imagecopyresampled')
            && function_exists('imagepng')
            && function_exists('imagedestroy');
    }

    private function buildOpportunityIconGallery(Collection $promotions): array
    {
        $gallery = [];

        foreach ($promotions as $promotion) {
            foreach ([
                ['field' => 'opportunity_primary_custom_icon_path', 'slot' => 'Bloque 1'],
                ['field' => 'opportunity_secondary_custom_icon_path', 'slot' => 'Bloque 2'],
            ] as $slotConfig) {
                $path = $promotion->{$slotConfig['field']} ?? null;

                if (! $path || isset($gallery[$path])) {
                    continue;
                }

                $gallery[$path] = [
                    'path' => $path,
                    'url' => asset('storage/'.$path),
                    'label' => ($promotion->title ?: 'Promoción visual').' · '.$slotConfig['slot'],
                ];
            }
        }

        return array_values($gallery);
    }

    private function availableOpportunityIconGalleryPaths(): array
    {
        return $this->restaurant->promotions()
            ->get(['opportunity_primary_custom_icon_path', 'opportunity_secondary_custom_icon_path'])
            ->flatMap(function (PublicMenuPromotion $promotion) {
                return [
                    $promotion->opportunity_primary_custom_icon_path,
                    $promotion->opportunity_secondary_custom_icon_path,
                ];
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function normalizeOpportunityGalleryPath(?string $path, array $availablePaths): ?string
    {
        $path = is_string($path) ? trim($path) : '';

        if ($path === '') {
            return null;
        }

        return in_array($path, $availablePaths, true) ? $path : null;
    }

    private function deleteOpportunityIconIfOrphaned(?string $path): void
    {
        if (! $path) {
            return;
        }

        $isStillReferenced = $this->restaurant->promotions()
            ->where(function ($query) use ($path) {
                $query
                    ->where('opportunity_primary_custom_icon_path', $path)
                    ->orWhere('opportunity_secondary_custom_icon_path', $path);
            })
            ->exists();

        if (! $isStillReferenced) {
            Storage::disk('public')->delete($path);
        }
    }

    private function hasPreviewPromotionContent(Collection $promotions): bool
    {
        return filled($this->publicMenuPromoBadge)
            || filled($this->publicMenuPromoTitle)
            || filled($this->publicMenuPromoBody)
            || filled($this->publicMenuPromoCtaLabel)
            || filled($this->publicMenuPromoCtaUrl)
            || filled($this->resolvePreviewImageUrl($promotions));
    }

    private function showBannerBackgroundWarning(Collection $promotions): bool
    {
        return ! $this->publicMenuPromoImageOnly
            && $this->publicMenuPromoImageAsBackground
            && ! filled($this->resolvePreviewImageUrl($promotions));
    }

    private function showImageOnlyWarning(Collection $promotions): bool
    {
        return $this->publicMenuPromoImageOnly
            && ! filled($this->resolvePreviewImageUrl($promotions));
    }

    private function buildFlatPromotionAppearancePresets(): array
    {
        return collect(PublicMenuPromotion::PROMOTION_APPEARANCE_PRESETS)
            ->map(function (array $preset, string $presetKey) {
                $groupKey = $preset['group'] ?? 'general';

                return [
                    'key' => $presetKey,
                    'group_key' => $groupKey,
                    'group_label' => $groupKey === 'negocio' ? 'Negocio' : 'General',
                    'group_description' => $groupKey === 'negocio'
                        ? 'Pensado para tipos de carta concretos.'
                        : 'Base flexible para campañas de cualquier rubro.',
                    'preset' => $preset + [
                        'variant_label' => PublicMenuPromotion::variantLabel($preset['variant'] ?? null),
                        'theme_label' => PublicMenuPromotion::themeLabel($preset['theme'] ?? null),
                        'cta_style_label' => PublicMenuPromotion::ctaStyleLabel($preset['cta_style'] ?? null),
                        'content_alignment_label' => PublicMenuPromotion::contentAlignmentLabel($preset['content_alignment'] ?? null),
                        'image_fit_label' => PublicMenuPromotion::imageFitLabel($preset['image_fit'] ?? null),
                        'decoration_style_label' => PublicMenuPromotion::decorationStyleLabel($preset['decoration_style'] ?? null),
                    ],
                ];
            })
            ->values()
            ->all();
    }

    private function refreshPromoImageDiagnostics(): void
    {
        [$recommendedWidth, $recommendedHeight, $recommendationLabel] = $this->resolveRecommendedImageSpec();

        $this->promoImageRecommendation = sprintf(
            'Recomendado: %s px (%s).',
            number_format($recommendedWidth, 0, ',', '.' ).' x '.number_format($recommendedHeight, 0, ',', '.'),
            $recommendationLabel,
        );

        $dimensions = $this->resolveCurrentImageDimensions();

        $this->promoImageWidth = $dimensions['width'];
        $this->promoImageHeight = $dimensions['height'];
        $this->promoImageWarning = null;

        if (! $this->promoImageWidth || ! $this->promoImageHeight) {
            return;
        }

        $currentRatio = $this->promoImageWidth / $this->promoImageHeight;
        $expectedRatio = $recommendedWidth / $recommendedHeight;

        if (abs($currentRatio - $expectedRatio) <= self::IMAGE_WARNING_TOLERANCE) {
            return;
        }

        $this->promoImageWarning = sprintf(
            'La imagen cargada (%s x %s) se aleja del formato sugerido y puede recortarse de forma agresiva en %s.',
            number_format($this->promoImageWidth, 0, ',', '.'),
            number_format($this->promoImageHeight, 0, ',', '.'),
            $recommendationLabel,
        );
    }

    private function resolveRecommendedImageSpec(): array
    {
        if ($this->publicMenuPromoImageFrame === 'square') {
            return [1200, 1200, 'formato cuadrado'];
        }

        if ($this->publicMenuPromoImageOnly || $this->publicMenuPromoVariant === 'banner') {
            return [1600, 900, 'formato horizontal'];
        }

        return [1200, 900, 'imagen de apoyo horizontal'];
    }

    private function resolveCurrentImageDimensions(): array
    {
        if ($this->removePromoImage) {
            return ['width' => null, 'height' => null];
        }

        if ($this->promoImage) {
            return $this->readImageDimensions($this->promoImage->getRealPath());
        }

        if (! $this->selectedPromotionId) {
            return ['width' => null, 'height' => null];
        }

        $imagePath = optional($this->restaurant->promotions()->find($this->selectedPromotionId))->image_path;

        if (! $imagePath || ! Storage::disk('public')->exists($imagePath)) {
            return ['width' => null, 'height' => null];
        }

        return $this->readImageDimensions(Storage::disk('public')->path($imagePath));
    }

    private function readImageDimensions(?string $path): array
    {
        if (! $path || ! is_file($path)) {
            return ['width' => null, 'height' => null];
        }

        $dimensions = @getimagesize($path);

        if (! $dimensions) {
            return ['width' => null, 'height' => null];
        }

        return [
            'width' => $dimensions[0] ?? null,
            'height' => $dimensions[1] ?? null,
        ];
    }

    private function resolveCarouselConstraint(?int $excludePromotionId = null): array
    {
        $promotions = $this->promotionsInCurrentCarousel($excludePromotionId);

        if ($promotions->isEmpty()) {
            return [];
        }

        $kind = $this->resolveCarouselKind($promotions->first());

        return [
            'kind' => $kind,
            'label' => $this->describeCarouselKind($kind),
            'count' => $promotions->count(),
        ];
    }

    private function promotionsInCurrentCarousel(?int $excludePromotionId = null): Collection
    {
        $query = $this->restaurant->promotions()
            ->where('display_mode', $this->publicMenuPromoDisplayMode);

        if ($this->publicMenuPromoDisplayMode === 'category' && $this->publicMenuPromoCategoryId !== '') {
            $query->where('category_id', (int) $this->publicMenuPromoCategoryId);
        } elseif ($this->publicMenuPromoDisplayMode === 'category') {
            $query->whereRaw('1 = 0');
        }

        if ($excludePromotionId) {
            $query->whereKeyNot($excludePromotionId);
        }

        return $query->ordered()->get();
    }

    private function resolveCarouselKind($promotion): string
    {
        $isImageOnly = (bool) data_get($promotion, 'image_only', false);

        if (! $isImageOnly) {
            return 'standard';
        }

        return data_get($promotion, 'image_frame', 'landscape') === 'square'
            ? 'image-only-square'
            : 'image-only-landscape';
    }

    private function describeCarouselKind(string $kind): string
    {
        return match ($kind) {
            'image-only-square' => 'solo imagen cuadrada',
            'image-only-landscape' => 'solo imagen horizontal',
            default => 'promociones completas',
        };
    }

    private function buildPromotionSummaries(Collection $promotions): array
    {
        $groups = $promotions->groupBy(fn (PublicMenuPromotion $promotion) => $this->resolveCarouselGroupKey($promotion));

        return $promotions->mapWithKeys(function (PublicMenuPromotion $promotion) use ($groups) {
            $groupPromotions = $groups->get($this->resolveCarouselGroupKey($promotion), collect());
            $kind = $this->resolveCarouselKind($promotion);

            return [
                $promotion->id => [
                    'zone_label' => $this->describePromotionZone($promotion),
                    'group_count' => $groupPromotions->count(),
                    'carousel_label' => $this->describeCarouselKind($kind),
                ],
            ];
        })->all();
    }

    private function applyCarouselConstraintDefaults(): void
    {
        $constraint = $this->resolveCarouselConstraint($this->selectedPromotionId);

        if ($constraint === []) {
            return;
        }

        if ($constraint['kind'] === 'standard') {
            $this->publicMenuPromoImageOnly = false;
            $this->publicMenuPromoImageFrame = 'landscape';

            return;
        }

        $this->publicMenuPromoImageOnly = true;
        $this->publicMenuPromoImageFrame = $constraint['kind'] === 'image-only-square' ? 'square' : 'landscape';
    }

    private function resolveCarouselGroupKey($promotion): string
    {
        $displayMode = (string) data_get($promotion, 'display_mode', 'inline');
        $categoryId = $displayMode === 'category'
            ? (string) (data_get($promotion, 'category_id') ?? 'none')
            : 'global';

        return $displayMode.':'.$categoryId;
    }

    private function describePromotionZone($promotion): string
    {
        $displayMode = (string) data_get($promotion, 'display_mode', 'inline');

        return match ($displayMode) {
            'strip' => 'Franja fija destacada',
            'popup' => 'Popup al abrir',
            'category' => 'Categoría: '.(data_get($promotion, 'category.name') ?: 'sin categoría'),
            default => 'Bloque antes de categorías',
        };
    }
}