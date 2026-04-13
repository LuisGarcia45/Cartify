@php
    $resolveTextColor = static function (string $hex): string {
        $sanitized = ltrim($hex, '#');

        if (strlen($sanitized) !== 6) {
            return '#0f172a';
        }

        $red = hexdec(substr($sanitized, 0, 2));
        $green = hexdec(substr($sanitized, 2, 2));
        $blue = hexdec(substr($sanitized, 4, 2));
        $luminance = (($red * 299) + ($green * 587) + ($blue * 114)) / 1000;

        return $luminance > 150 ? '#0f172a' : '#ffffff';
    };
    $disableImageOnlyToggle = $lockedCarouselKind !== null;
    $disableLandscapeFrame = $lockedCarouselKind === 'image-only-square';
    $disableSquareFrame = $lockedCarouselKind === 'image-only-landscape';
@endphp

<div class="system-page space-y-6">
    <section class="system-panel p-6">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-brand)]">Campañas</p>
                <h3 class="mt-1 text-xl font-semibold text-[color:var(--app-ink)]">Tus promociones</h3>
                <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Gestiona tus campañas desde arriba y deja el editor con más espacio para trabajar la pestaña General y la pestaña Apariencia.</p>
            </div>
            <button type="button" wire:click="startCreatingPromotion" class="app-primary-btn gap-2 text-sm">
                <iconify-icon icon="mdi:plus" class="text-lg"></iconify-icon>
                Nueva
            </button>
        </div>

        <div x-data class="space-y-3">
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs text-[color:var(--app-muted)]">Desliza para revisar tus campañas sin empujar el editor hacia abajo.</p>
                <div class="flex items-center gap-2">
                    <button type="button" x-on:click="$refs.promotionsTrack.scrollBy({ left: -360, behavior: 'smooth' })" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-[color:var(--app-stroke)] bg-white text-[color:var(--app-muted)] transition hover:border-[color:var(--app-brand)] hover:text-[color:var(--app-brand)]">
                        <iconify-icon icon="mdi:chevron-left" class="text-lg"></iconify-icon>
                    </button>
                    <button type="button" x-on:click="$refs.promotionsTrack.scrollBy({ left: 360, behavior: 'smooth' })" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-[color:var(--app-stroke)] bg-white text-[color:var(--app-muted)] transition hover:border-[color:var(--app-brand)] hover:text-[color:var(--app-brand)]">
                        <iconify-icon icon="mdi:chevron-right" class="text-lg"></iconify-icon>
                    </button>
                </div>
            </div>

            <div x-ref="promotionsTrack" class="flex snap-x snap-mandatory gap-4 overflow-x-auto pb-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                @forelse($promotions as $promotion)
                    <article class="w-[320px] shrink-0 snap-start overflow-hidden rounded-[26px] border transition xl:w-[360px] {{ $selectedPromotionId === $promotion->id ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/35 shadow-[0_18px_30px_rgba(29,99,201,0.12)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_26px_rgba(15,23,42,0.06)]' }}">
                        <button type="button" wire:click="editPromotion({{ $promotion->id }})" class="w-full text-left">
                            <div class="border-b border-[color:var(--app-stroke)]/70 px-4 py-4 sm:px-5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex rounded-full border border-[color:var(--app-stroke)] bg-white/80 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-muted)]">Campaña {{ $loop->iteration }}</span>
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $promotion->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $promotion->is_active ? 'Activa' : 'Pausada' }}</span>
                                        </div>
                                        <p class="mt-3 truncate text-base font-semibold text-[color:var(--app-ink)]">{{ $promotion->title ?: ($promotion->image_only ? 'Promoción visual' : 'Promoción sin título') }}</p>
                                        <p class="mt-1 text-sm text-[color:var(--app-muted)]">{{ $promotionSummaries[$promotion->id]['zone_label'] ?? ucfirst($promotion->display_mode) }}</p>
                                    </div>
                                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-[color:var(--app-stroke)] bg-white/85 text-[color:var(--app-muted)] transition {{ $selectedPromotionId === $promotion->id ? 'border-[color:var(--app-brand)] text-[color:var(--app-brand)]' : '' }}">
                                        <iconify-icon icon="mdi:pencil-outline" class="text-lg"></iconify-icon>
                                    </span>
                                </div>
                            </div>

                            <div class="space-y-4 px-4 py-4 sm:px-5">
                                <div class="flex flex-wrap gap-2 text-[11px] font-medium">
                                    <span class="rounded-full bg-[color:var(--app-brand-soft)]/60 px-2.5 py-1 text-[color:var(--app-brand-deep)]">{{ $promotionSummaries[$promotion->id]['carousel_label'] ?? 'promociones completas' }}</span>
                                    <span class="rounded-full bg-[color:var(--app-panel)] px-2.5 py-1 text-[color:var(--app-muted)]">{{ $promotionSummaries[$promotion->id]['group_count'] ?? 1 }} elemento{{ ($promotionSummaries[$promotion->id]['group_count'] ?? 1) === 1 ? '' : 's' }}</span>
                                    <span class="rounded-full bg-[color:var(--app-panel)] px-2.5 py-1 text-[color:var(--app-muted)]">{{ $promotion->image_only ? 'Solo imagen' : 'Con contenido' }}</span>
                                    <span class="rounded-full bg-[color:var(--app-panel)] px-2.5 py-1 text-[color:var(--app-muted)]">{{ $promotion->variant_label }}</span>
                                    @if($promotion->operationalPromotion)
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-emerald-700">Aplica en pedido</span>
                                    @endif
                                </div>

                                @if($promotion->display_mode === 'category' && $promotion->category)
                                    <p class="text-xs font-medium text-[color:var(--app-brand)]">Categoría: {{ $promotion->category->name }}</p>
                                @endif

                                @if($promotion->badge)
                                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[color:var(--app-brand)]">{{ $promotion->badge }}</p>
                                @endif

                                @if($promotion->body)
                                    <p class="line-clamp-2 text-sm leading-6 text-[color:var(--app-muted)]">{{ $promotion->body }}</p>
                                @else
                                    <p class="text-sm text-[color:var(--app-muted)]">Esta campaña no tiene descripción adicional.</p>
                                @endif

                                @if($promotion->operationalPromotion)
                                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/90 px-3 py-3 text-xs text-emerald-900">
                                        <p class="font-semibold">{{ $promotion->operationalPromotion->name }}</p>
                                        <p class="mt-1">{{ $promotion->operationalPromotion->scope_label }} · {{ $promotion->operationalPromotion->application_summary }}</p>
                                        @if($promotion->operationalPromotion->category)
                                            <p class="mt-1 text-emerald-800">Categoría: {{ $promotion->operationalPromotion->category->name }}</p>
                                        @endif
                                        @if($promotion->operationalPromotion->product)
                                            <p class="mt-1 text-emerald-800">Producto: {{ $promotion->operationalPromotion->product->name }}</p>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </button>

                        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-[color:var(--app-stroke)]/70 bg-[color:var(--app-panel)]/28 px-4 py-3 sm:px-5">
                            <button type="button" wire:click="togglePromotion({{ $promotion->id }})" class="app-muted-btn flex-1 justify-center gap-2 px-3 text-xs sm:flex-none">
                                    <iconify-icon icon="{{ $promotion->is_active ? 'mdi:toggle-switch' : 'mdi:toggle-switch-off-outline' }}" class="text-lg"></iconify-icon>
                                    {{ $promotion->is_active ? 'Pausar' : 'Activar' }}
                            </button>
                            <button type="button" wire:click="deletePromotion({{ $promotion->id }})" wire:confirm="¿Eliminar esta promoción?" class="app-muted-btn flex-1 justify-center gap-2 px-3 text-xs text-rose-700 sm:flex-none">
                                    <iconify-icon icon="mdi:trash-can-outline" class="text-lg"></iconify-icon>
                                    Eliminar
                            </button>
                        </div>
                    </article>
                @empty
                    <div class="w-full rounded-2xl border border-dashed border-[color:var(--app-stroke)] bg-white/78 p-5 text-sm text-[color:var(--app-muted)]">
                        Aún no has creado promociones. Empieza con una campaña principal y luego añade variantes o temporadas.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.08fr)_460px] 2xl:grid-cols-[minmax(0,1.18fr)_540px]" x-data="{
            editorTab: 'general',
            showOpportunityGuideModal: false,
            generalImageOnly: $wire.entangle('publicMenuPromoImageOnly'),
            generalBadge: $wire.entangle('publicMenuPromoBadge'),
            generalTitle: $wire.entangle('publicMenuPromoTitle'),
            generalBody: $wire.entangle('publicMenuPromoBody'),
            generalStartsAt: $wire.entangle('publicMenuPromoStartsAt'),
            generalEndsAt: $wire.entangle('publicMenuPromoEndsAt'),
            generalDisplayMode: $wire.entangle('publicMenuPromoDisplayMode'),
            generalCategoryId: $wire.entangle('publicMenuPromoCategoryId'),
            generalCtaLabel: $wire.entangle('publicMenuPromoCtaLabel'),
            generalCtaUrl: $wire.entangle('publicMenuPromoCtaUrl'),
            generalOpportunityPrimaryIcon: $wire.entangle('publicMenuPromoOpportunityPrimaryIcon'),
            generalOpportunityPrimaryLabel: $wire.entangle('publicMenuPromoOpportunityPrimaryLabel'),
            generalOpportunityPrimaryValue: $wire.entangle('publicMenuPromoOpportunityPrimaryValue'),
            generalOpportunityPrimaryIconShape: $wire.entangle('publicMenuPromoOpportunityPrimaryCustomIconShape'),
            generalOpportunityPrimaryGalleryPath: $wire.entangle('publicMenuPromoOpportunityPrimaryGalleryPath'),
            generalRemoveOpportunityPrimaryCustomIcon: $wire.entangle('removeOpportunityPrimaryCustomIcon'),
            generalOpportunitySecondaryIcon: $wire.entangle('publicMenuPromoOpportunitySecondaryIcon'),
            generalOpportunitySecondaryLabel: $wire.entangle('publicMenuPromoOpportunitySecondaryLabel'),
            generalOpportunitySecondaryValue: $wire.entangle('publicMenuPromoOpportunitySecondaryValue'),
            generalOpportunitySecondaryIconShape: $wire.entangle('publicMenuPromoOpportunitySecondaryCustomIconShape'),
            generalOpportunitySecondaryGalleryPath: $wire.entangle('publicMenuPromoOpportunitySecondaryGalleryPath'),
            generalRemoveOpportunitySecondaryCustomIcon: $wire.entangle('removeOpportunitySecondaryCustomIcon'),
            generalIsActive: $wire.entangle('publicMenuPromoIsActive'),
            operationalEnabled: $wire.entangle('operationalPromoEnabled'),
            operationalName: $wire.entangle('operationalPromoName'),
            operationalIsActive: $wire.entangle('operationalPromoIsActive'),
            operationalMechanic: $wire.entangle('operationalPromoMechanic'),
            operationalScopeType: $wire.entangle('operationalPromoScopeType'),
            operationalCategoryId: $wire.entangle('operationalPromoCategoryId'),
            operationalProductId: $wire.entangle('operationalPromoProductId'),
            operationalDiscountType: $wire.entangle('operationalPromoDiscountType'),
            operationalDiscountValue: $wire.entangle('operationalPromoDiscountValue'),
            operationalTriggerQuantity: $wire.entangle('operationalPromoTriggerQuantity'),
            operationalChargedQuantity: $wire.entangle('operationalPromoChargedQuantity'),
            operationalMinimumSubtotal: $wire.entangle('operationalPromoMinimumSubtotal'),
            operationalStartTime: $wire.entangle('operationalPromoStartTime'),
            operationalEndTime: $wire.entangle('operationalPromoEndTime'),
            operationalStartsAt: $wire.entangle('operationalPromoStartsAt'),
            operationalEndsAt: $wire.entangle('operationalPromoEndsAt'),
            generalImageFrame: $wire.entangle('publicMenuPromoImageFrame'),
            generalRemovePromoImage: $wire.entangle('removePromoImage'),
            appearanceSelectedPreset: $wire.entangle('selectedAppearancePreset'),
            appearanceTheme: $wire.entangle('publicMenuPromoTheme'),
            appearanceVariant: $wire.entangle('publicMenuPromoVariant'),
            appearanceCtaStyle: $wire.entangle('publicMenuPromoCtaStyle'),
            appearanceContentAlignment: $wire.entangle('publicMenuPromoContentAlignment'),
            appearanceCompositionStyle: $wire.entangle('publicMenuPromoCompositionStyle'),
            appearanceImageFit: $wire.entangle('publicMenuPromoImageFit'),
            appearanceDecorationStyle: $wire.entangle('publicMenuPromoDecorationStyle'),
            appearanceBackgroundColorStart: $wire.entangle('publicMenuPromoBackgroundColorStart'),
            appearanceBackgroundColorEnd: $wire.entangle('publicMenuPromoBackgroundColorEnd'),
            appearanceImageAsBackground: $wire.entangle('publicMenuPromoImageAsBackground'),
            initialPreviewImageUrl: @js($previewImageUrl),
            filePreviewUrl: null,
            initialPreviewOpportunityPrimaryIconUrl: @js($previewOpportunityPrimaryIconUrl),
            initialPreviewOpportunitySecondaryIconUrl: @js($previewOpportunitySecondaryIconUrl),
            filePreviewOpportunityPrimaryIconUrl: null,
            filePreviewOpportunitySecondaryIconUrl: null,
            appearanceThemeLabels: @js(\App\Models\PublicMenuPromotion::THEME_LABELS),
            previewDisplayModeLabels: @js(\App\Models\PublicMenuPromotion::DISPLAY_MODE_LABELS),
            previewOpportunityIconOptions: @js($promotionOpportunityIconOptions),
            previewOpportunityGalleryMap: @js(collect($opportunityIconGallery)->mapWithKeys(fn (array $item) => [$item['path'] => $item['url']])->all()),
            appearancePresetDefinitions: @js(collect($flatPromotionAppearancePresets)->mapWithKeys(function (array $entry) {
                return [$entry['key'] => [
                    'theme' => $entry['preset']['theme'],
                    'background_start' => $entry['preset']['background_start'],
                    'background_end' => $entry['preset']['background_end'],
                ]];
            })->all()),
            previewThemeStyles: {
                emerald: {
                    surface: 'linear-gradient(135deg, rgba(255,255,255,0.98), rgba(220,252,231,0.76), rgba(219,234,254,0.78))',
                    text: '#0f172a',
                    muted: 'rgba(15, 23, 42, 0.72)',
                    badgeBg: 'rgba(15,118,110,0.12)',
                    badgeText: '#115e59',
                },
                sunset: {
                    surface: 'linear-gradient(135deg, rgba(255,247,237,0.98), rgba(254,215,170,0.72), rgba(254,240,138,0.68))',
                    text: '#1c1917',
                    muted: 'rgba(41, 37, 36, 0.74)',
                    badgeBg: 'rgba(234,88,12,0.12)',
                    badgeText: '#9a3412',
                },
                berry: {
                    surface: 'linear-gradient(135deg, rgba(255,241,242,0.98), rgba(251,207,232,0.72), rgba(224,231,255,0.72))',
                    text: '#1f2937',
                    muted: 'rgba(31, 41, 55, 0.72)',
                    badgeBg: 'rgba(190,24,93,0.12)',
                    badgeText: '#9d174d',
                },
                midnight: {
                    surface: 'linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.94), rgba(15,118,110,0.72))',
                    text: '#ffffff',
                    muted: 'rgba(255,255,255,0.82)',
                    badgeBg: 'rgba(255,255,255,0.12)',
                    badgeText: '#ffffff',
                },
            },
            presetCarouselOffset: 0,
            restorePresetCarousel() {
                this.$nextTick(() => {
                    if (this.$refs.presetTrack) {
                        this.$refs.presetTrack.scrollLeft = this.presetCarouselOffset;
                    }
                });
            },
            normalizeAppearanceColor(value) {
                return typeof value === 'string' ? value.trim().toLowerCase() : '';
            },
            syncAppearancePresetSelection() {
                const match = Object.entries(this.appearancePresetDefinitions).find(([, preset]) => {
                    return this.appearanceTheme === preset.theme
                        && this.normalizeAppearanceColor(this.appearanceBackgroundColorStart) === this.normalizeAppearanceColor(preset.background_start)
                        && this.normalizeAppearanceColor(this.appearanceBackgroundColorEnd) === this.normalizeAppearanceColor(preset.background_end);
                });

                this.appearanceSelectedPreset = match ? match[0] : '';
            },
            applyAppearancePresetLocally(presetKey) {
                const preset = this.appearancePresetDefinitions[presetKey];

                if (!preset) {
                    return;
                }

                this.appearanceTheme = preset.theme;
                this.appearanceBackgroundColorStart = preset.background_start;
                this.appearanceBackgroundColorEnd = preset.background_end;
                this.appearanceSelectedPreset = presetKey;
            },
            applyPhraseSuggestionLocal(target, phrase) {
                if (!phrase) {
                    return;
                }

                if (target === 'cta') {
                    if (this.generalCtaLabel.includes(phrase)) {
                        return;
                    }

                    this.generalCtaLabel = this.generalCtaLabel === '' ? phrase : `${this.generalCtaLabel} · ${phrase}`.trim();
                    return;
                }

                if (this.generalBody.includes(phrase)) {
                    return;
                }

                this.generalBody = this.generalBody === '' ? phrase : `${this.generalBody}\n${phrase}`.trim();
            },
            appearanceThemeLabel() {
                return this.appearanceThemeLabels[this.appearanceTheme] ?? 'Personalizado';
            },
            currentPreviewImageUrl() {
                if (this.filePreviewUrl) {
                    return this.filePreviewUrl;
                }

                return this.generalRemovePromoImage ? null : this.initialPreviewImageUrl;
            },
            onPreviewImageChange(event) {
                const [file] = event.target.files || [];

                if (this.filePreviewUrl) {
                    URL.revokeObjectURL(this.filePreviewUrl);
                    this.filePreviewUrl = null;
                }

                if (!file) {
                    return;
                }

                this.generalRemovePromoImage = false;
                this.filePreviewUrl = URL.createObjectURL(file);
            },
            currentPreviewOpportunityIconUrl(slot) {
                const isPrimary = slot === 'primary';
                const filePreviewUrl = isPrimary ? this.filePreviewOpportunityPrimaryIconUrl : this.filePreviewOpportunitySecondaryIconUrl;
                const removeFlag = isPrimary ? this.generalRemoveOpportunityPrimaryCustomIcon : this.generalRemoveOpportunitySecondaryCustomIcon;
                const selectedGalleryPath = isPrimary ? this.generalOpportunityPrimaryGalleryPath : this.generalOpportunitySecondaryGalleryPath;
                const initialUrl = isPrimary ? this.initialPreviewOpportunityPrimaryIconUrl : this.initialPreviewOpportunitySecondaryIconUrl;

                if (filePreviewUrl) {
                    return filePreviewUrl;
                }

                if (!removeFlag && selectedGalleryPath && this.previewOpportunityGalleryMap[selectedGalleryPath]) {
                    return this.previewOpportunityGalleryMap[selectedGalleryPath];
                }

                return removeFlag ? null : initialUrl;
            },
            onPreviewOpportunityIconChange(slot, event) {
                const [file] = event.target.files || [];
                const isPrimary = slot === 'primary';
                const previewKey = isPrimary ? 'filePreviewOpportunityPrimaryIconUrl' : 'filePreviewOpportunitySecondaryIconUrl';
                const removeKey = isPrimary ? 'generalRemoveOpportunityPrimaryCustomIcon' : 'generalRemoveOpportunitySecondaryCustomIcon';
                const galleryKey = isPrimary ? 'generalOpportunityPrimaryGalleryPath' : 'generalOpportunitySecondaryGalleryPath';

                if (this[previewKey]) {
                    URL.revokeObjectURL(this[previewKey]);
                    this[previewKey] = null;
                }

                if (!file) {
                    return;
                }

                this[removeKey] = false;
                this[galleryKey] = '';
                this[previewKey] = URL.createObjectURL(file);
            },
            onOpportunityGalleryChange(slot) {
                const isPrimary = slot === 'primary';
                const previewKey = isPrimary ? 'filePreviewOpportunityPrimaryIconUrl' : 'filePreviewOpportunitySecondaryIconUrl';
                const removeKey = isPrimary ? 'generalRemoveOpportunityPrimaryCustomIcon' : 'generalRemoveOpportunitySecondaryCustomIcon';
                const uploadProperty = isPrimary ? 'publicMenuPromoOpportunityPrimaryUpload' : 'publicMenuPromoOpportunitySecondaryUpload';
                const uploadRef = isPrimary ? this.$refs.primaryOpportunityUpload : this.$refs.secondaryOpportunityUpload;

                if (this[previewKey]) {
                    URL.revokeObjectURL(this[previewKey]);
                    this[previewKey] = null;
                }

                if (uploadRef) {
                    uploadRef.value = '';
                }

                this[removeKey] = false;
                this.$wire.set(uploadProperty, null);
            },
            previewOpportunityIconShape(shape) {
                return shape === 'circle'
                    ? 'rounded-full'
                    : (shape === 'square' ? 'rounded-none' : 'rounded-2xl');
            },
            previewHasContent() {
                return Boolean(this.generalBadge || this.generalTitle || this.generalBody || this.generalCtaLabel || this.generalCtaUrl || this.currentPreviewImageUrl());
            },
            previewDisplayModeLabel() {
                return this.previewDisplayModeLabels[this.generalDisplayMode] ?? this.previewDisplayModeLabels.inline;
            },
            previewScheduleLabel() {
                if (this.generalStartsAt && this.generalEndsAt) {
                    return `Válida del ${this.formatPreviewDate(this.generalStartsAt)} al ${this.formatPreviewDate(this.generalEndsAt)}`;
                }

                if (this.generalStartsAt) {
                    return `Disponible desde ${this.formatPreviewDate(this.generalStartsAt)}`;
                }

                if (this.generalEndsAt) {
                    return `Disponible hasta ${this.formatPreviewDate(this.generalEndsAt)}`;
                }

                return '';
            },
            formatPreviewDate(value) {
                if (!value || !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
                    return '';
                }

                const [year, month, day] = value.split('-');
                return `${day}/${month}/${year}`;
            },
            previewThemeConfig() {
                return this.previewThemeStyles[this.appearanceTheme] ?? this.previewThemeStyles.emerald;
            },
            previewPanelStyle() {
                const imageUrl = this.currentPreviewImageUrl();
                const baseOverlay = 'linear-gradient(135deg, rgba(15,23,42,0.76), rgba(15,118,110,0.48))';

                if (this.generalImageOnly && imageUrl) {
                    return `background-image: url(\'${imageUrl}\'); background-size: cover; background-position: center;`;
                }

                if (this.appearanceImageAsBackground && imageUrl && !this.generalImageOnly) {
                    return `background-image: ${baseOverlay}, url(\'${imageUrl}\'); background-size: cover; background-position: center;`;
                }

                return `background-image: linear-gradient(135deg, ${this.appearanceBackgroundColorStart}, ${this.appearanceBackgroundColorEnd});`;
            },
            previewTextAlignClass() {
                return {
                    left: 'text-left items-start',
                    center: 'text-center items-center',
                    right: 'text-right items-end',
                    apart: 'text-left items-start',
                }[this.appearanceContentAlignment] ?? 'text-left items-start';
            },
            previewCtaJustifyClass() {
                return {
                    left: 'justify-start',
                    center: 'justify-center',
                    right: 'justify-end',
                    apart: 'justify-between',
                }[this.appearanceContentAlignment] ?? 'justify-start';
            },
            previewVariantGridClass() {
                return {
                    spotlight: 'lg:grid-cols-[minmax(0,1fr)_280px]',
                    split: 'lg:grid-cols-[minmax(0,1.1fr)_240px]',
                    banner: 'lg:grid-cols-1',
                }[this.appearanceVariant] ?? 'lg:grid-cols-[minmax(0,1fr)_280px]';
            },
            previewCardExtraClass() {
                return this.appearanceVariant === 'banner' ? 'px-6 py-5' : 'px-6 py-6';
            },
            previewCtaClass() {
                return {
                    solid: 'bg-[color:var(--app-brand)] text-white shadow-[0_12px_24px_rgba(29,99,201,0.22)]',
                    soft: 'bg-white/30 text-[color:var(--app-ink)] ring-1 ring-white/25',
                    outline: 'border border-current bg-transparent',
                    ghost: 'bg-black/10 text-current',
                }[this.appearanceCtaStyle] ?? 'bg-[color:var(--app-brand)] text-white';
            },
            previewDecorationClass() {
                return {
                    glow: 'ring-1 ring-white/18 shadow-[0_24px_52px_rgba(15,23,42,0.18)]',
                    glass: 'border-white/35 bg-white/10 backdrop-blur-[10px] shadow-[0_20px_45px_rgba(15,23,42,0.16)]',
                    outline: 'border-2 ring-1 ring-white/26',
                    pattern: '',
                    none: '',
                }[this.appearanceDecorationStyle] ?? '';
            },
            previewShowPattern() {
                return this.appearanceDecorationStyle === 'pattern';
            },
            previewShowsVisualColumn() {
                return !this.appearanceImageAsBackground;
            },
            previewImageFrameClass() {
                return this.generalImageFrame === 'square' ? 'aspect-square max-w-[280px]' : 'aspect-[4/3] max-w-[300px]';
            },
            previewOpportunityIcon(iconKey) {
                const option = this.previewOpportunityIconOptions[iconKey] ?? this.previewOpportunityIconOptions.percent;

                return {
                    glyph: option?.preview_glyph ?? '%',
                    color: iconKey === 'clock'
                        ? 'text-red-500 drop-shadow-[0_8px_18px_rgba(239,68,68,0.34)]'
                        : iconKey === 'tag'
                            ? 'text-cyan-500 drop-shadow-[0_8px_18px_rgba(6,182,212,0.34)]'
                            : iconKey === 'star'
                                ? 'text-fuchsia-500 drop-shadow-[0_8px_18px_rgba(217,70,239,0.34)]'
                                : iconKey === 'fire'
                                    ? 'text-orange-500 drop-shadow-[0_8px_18px_rgba(249,115,22,0.34)]'
                                    : iconKey === 'gift'
                                        ? 'text-emerald-500 drop-shadow-[0_8px_18px_rgba(16,185,129,0.34)]'
                                        : 'text-yellow-400 drop-shadow-[0_8px_18px_rgba(250,204,21,0.38)]',
                };
            },
            previewOpportunityItems() {
                return [
                    {
                        iconUrl: this.currentPreviewOpportunityIconUrl('primary'),
                        iconShapeClass: this.previewOpportunityIconShape(this.generalOpportunityPrimaryIconShape),
                        ...this.previewOpportunityIcon(this.generalOpportunityPrimaryIcon),
                        label: this.generalOpportunityPrimaryLabel || 'Oferta',
                        value: this.generalOpportunityPrimaryValue || this.generalBadge || 'Beneficio visible para activar la compra',
                    },
                    {
                        iconUrl: this.currentPreviewOpportunityIconUrl('secondary'),
                        iconShapeClass: this.previewOpportunityIconShape(this.generalOpportunitySecondaryIconShape),
                        ...this.previewOpportunityIcon(this.generalOpportunitySecondaryIcon),
                        label: this.generalOpportunitySecondaryLabel || 'Oportunidad',
                        value: this.generalOpportunitySecondaryValue || this.previewScheduleLabel() || 'Momento ideal para aprovechar esta promo',
                    },
                ];
            },
            previewCompositionBadgeLabel() {
                if (this.generalBadge) {
                    return this.generalBadge;
                }

                return {
                    commercial: 'Oferta activa',
                    modular: 'Bloque destacado',
                    editorial: 'Selección curada',
                }[this.appearanceCompositionStyle || 'editorial'] ?? 'Selección curada';
            },
            previewCompositionLeadItem() {
                if ((this.appearanceCompositionStyle || 'editorial') !== 'commercial') {
                    return null;
                }

                return {
                    glyph: '%',
                    color: 'text-yellow-400 drop-shadow-[0_8px_18px_rgba(250,204,21,0.38)]',
                    label: 'Beneficio principal',
                    value: this.previewCompositionBadgeLabel(),
                    description: this.previewScheduleLabel(),
                };
            },
            previewCompositionSupportItems() {
                if ((this.appearanceCompositionStyle || 'editorial') !== 'modular') {
                    return [];
                }

                const items = [];

                if (this.previewScheduleLabel()) {
                    items.push({ glyph: '!', color: 'text-red-500 drop-shadow-[0_8px_18px_rgba(239,68,68,0.34)]', label: 'Vigencia', value: this.previewScheduleLabel() });
                }

                if (this.generalBadge && !this.previewScheduleLabel()) {
                    items.push({ glyph: '*', color: 'text-yellow-400 drop-shadow-[0_8px_18px_rgba(250,204,21,0.38)]', label: 'Especial', value: this.generalBadge });
                }

                return items;
            },
            previewPlaceholderIcons() {
                return [
                    { glyph: '%', color: 'text-yellow-400 drop-shadow-[0_8px_18px_rgba(250,204,21,0.38)]' },
                    { glyph: '*', color: 'text-red-500 drop-shadow-[0_8px_18px_rgba(239,68,68,0.32)]' },
                    { glyph: '!', color: 'text-blue-500 drop-shadow-[0_8px_18px_rgba(59,130,246,0.34)]' },
                ];
            },
            previewFallbackTitle() {
                return this.generalTitle || 'Oferta recomendada para hoy';
            },
            previewFallbackBody() {
                return this.generalBody || 'Aprovecha esta oportunidad del momento, destaca el valor de la promo y empuja una decisión de compra más rápida en la carta.';
            }
        }" x-on:promotion-appearance-preset-applied.window="restorePresetCarousel(); syncAppearancePresetSelection()">
        <section class="system-panel min-w-0 p-6 sm:p-8">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-brand)]">Editor promocional</p>
            <h3 class="mt-1 text-2xl font-semibold text-[color:var(--app-ink)]">{{ $selectedPromotionId ? 'Edita la campaña seleccionada' : 'Crea una nueva campaña' }}</h3>
            <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Ahora puedes gestionar varias promociones, probar distintas variantes visuales y revisar su posición real dentro de una simulación de la carta pública.</p>
        </div>

        <form wire:submit.prevent="save" enctype="multipart/form-data" class="space-y-6">
            <div class="inline-flex rounded-2xl border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/55 p-1">
                <button type="button" @click="editorTab = 'general'" :class="editorTab === 'general' ? 'bg-[color:var(--app-brand)] text-white shadow-[0_12px_24px_rgba(29,99,201,0.18)]' : 'text-[color:var(--app-muted)]'" class="rounded-[18px] px-4 py-2 text-sm font-medium transition">General</button>
                <button type="button" @click="editorTab = 'application'" :class="editorTab === 'application' ? 'bg-[color:var(--app-brand)] text-white shadow-[0_12px_24px_rgba(29,99,201,0.18)]' : 'text-[color:var(--app-muted)]'" class="rounded-[18px] px-4 py-2 text-sm font-medium transition">Aplicación</button>
                <button type="button" @click="editorTab = 'appearance'" :class="editorTab === 'appearance' ? 'bg-[color:var(--app-brand)] text-white shadow-[0_12px_24px_rgba(29,99,201,0.18)]' : 'text-[color:var(--app-muted)]'" class="rounded-[18px] px-4 py-2 text-sm font-medium transition">Apariencia</button>
            </div>

            <div x-show="editorTab === 'general'" x-cloak class="space-y-6">
                <div>
                    <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/45 px-4 py-4">
                        <label class="inline-flex items-start gap-3 text-sm text-[color:var(--app-ink)]">
                            <input type="checkbox" x-model="generalImageOnly" wire:model="publicMenuPromoImageOnly" @disabled($disableImageOnlyToggle) class="mt-0.5 rounded border-[color:var(--app-stroke)] text-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.18)] disabled:cursor-not-allowed disabled:opacity-50">
                            <span>
                                <span class="font-medium">Usar solo una imagen como promoción</span>
                                <span class="mt-1 block text-xs text-[color:var(--app-muted)]">Activa esta opción si quieres publicar una pieza gráfica sin título, texto ni botón. El formato de imagen puede ser horizontal o cuadrado.</span>
                                @if($lockedCarouselKind === 'standard')
                                    <span class="mt-2 block text-xs font-medium text-sky-800">Esta zona ya está ocupada por promociones completas. Aquí no se puede cambiar a solo imagen.</span>
                                @elseif(in_array($lockedCarouselKind, ['image-only-landscape', 'image-only-square'], true))
                                    <span class="mt-2 block text-xs font-medium text-sky-800">Esta zona ya quedó configurada como {{ $carouselConstraint['label'] }}. El modo visual se mantiene para conservar el carrusel.</span>
                                @endif
                            </span>
                        </label>
                    </div>
                </div>

                <div x-cloak x-show="!generalImageOnly">
                    <div>
                        <x-input-label for="public_menu_promo_badge" :value="__('Etiqueta corta (opcional)')" />
                        <x-text-input id="public_menu_promo_badge" x-model="generalBadge" wire:model="publicMenuPromoBadge" type="text" class="mt-1 block w-full" placeholder="Ej: Combo del día" />
                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoBadge')" />
                    </div>

                    <div>
                        <x-input-label for="public_menu_promo_title" :value="__('Título promocional (opcional)')" />
                        <x-text-input id="public_menu_promo_title" x-model="generalTitle" wire:model="publicMenuPromoTitle" type="text" class="mt-1 block w-full" placeholder="Ej: Martes de 2x1 en bebidas seleccionadas" />
                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoTitle')" />
                    </div>

                    <div>
                        <x-input-label for="public_menu_promo_body" :value="__('Descripción promocional (opcional)')" />
                        <textarea id="public_menu_promo_body" x-model="generalBody" wire:model="publicMenuPromoBody" rows="4" class="app-input mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] px-4 py-3 text-sm text-[color:var(--app-ink)]" placeholder="Ej: Disponible hasta las 8 pm. Consulta productos participantes y aprovecha la promoción del día."></textarea>
                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoBody')" />
                    </div>

                    <div class="mt-6 rounded-[28px] border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/42 p-5">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-[color:var(--app-ink)]">Biblioteca de frases</p>
                                <p class="mt-1 max-w-2xl text-xs text-[color:var(--app-muted)]">Agrega una o varias frases según tu gusto. Cada tarjeta suma texto descriptivo y se puede combinar con las demás.</p>
                            </div>
                            <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-muted)]">Sugerencias</span>
                        </div>

                        <div x-data class="mt-4 space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-xs text-[color:var(--app-muted)]">Desliza el carrusel y pulsa una frase para sumarla al texto o al botón.</p>
                                <div class="flex items-center gap-2">
                                    <button type="button" x-on:click="$refs.phraseTrack.scrollBy({ left: -340, behavior: 'smooth' })" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-[color:var(--app-stroke)] bg-white text-[color:var(--app-muted)] transition hover:border-[color:var(--app-brand)] hover:text-[color:var(--app-brand)]">
                                        <iconify-icon icon="mdi:chevron-left" class="text-lg"></iconify-icon>
                                    </button>
                                    <button type="button" x-on:click="$refs.phraseTrack.scrollBy({ left: 340, behavior: 'smooth' })" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-[color:var(--app-stroke)] bg-white text-[color:var(--app-muted)] transition hover:border-[color:var(--app-brand)] hover:text-[color:var(--app-brand)]">
                                        <iconify-icon icon="mdi:chevron-right" class="text-lg"></iconify-icon>
                                    </button>
                                </div>
                            </div>

                            <div x-ref="phraseTrack" class="flex snap-x snap-mandatory gap-4 overflow-x-auto pb-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                                @foreach($phraseLibrary as $groupKey => $group)
                                    <section class="w-[320px] shrink-0 snap-start rounded-[24px] border border-[color:var(--app-stroke)] bg-white/88 p-4 shadow-[0_14px_26px_rgba(15,23,42,0.05)] sm:w-[340px]">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="flex min-w-0 items-start gap-3">
                                                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $group['icon_shell_classes'] }}">
                                                    <iconify-icon icon="{{ $group['icon'] }}" class="text-xl {{ $group['icon_classes'] }}"></iconify-icon>
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="text-sm font-semibold text-[color:var(--app-ink)]">{{ $group['label'] }}</p>
                                                    <p class="mt-1 text-[11px] font-medium uppercase tracking-[0.16em] text-[color:var(--app-muted)]">Destino: {{ $group['target_label'] }}</p>
                                                </div>
                                            </div>
                                            <span class="rounded-full border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/55 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-muted)]">Agregar</span>
                                        </div>

                                        <div class="mt-4 flex flex-col gap-2">
                                            @foreach($group['phrases'] as $phraseIndex => $phrase)
                                                <button
                                                    type="button"
                                                    x-on:click="applyPhraseSuggestionLocal(@js($group['target'] ?? 'body'), @js($phrase))"
                                                    class="flex items-start gap-3 rounded-2xl border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/45 px-3 py-3 text-left text-xs font-medium text-[color:var(--app-ink)] transition hover:border-[color:var(--app-brand)] hover:bg-[color:var(--app-brand-soft)]/28"
                                                >
                                                    <iconify-icon icon="{{ $group['icon'] }}" class="mt-0.5 shrink-0 text-base {{ $group['icon_classes'] }}"></iconify-icon>
                                                    <span class="leading-5">{{ $phrase }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </section>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div x-cloak x-show="generalImageOnly" class="rounded-2xl border border-dashed border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/45 px-4 py-4 text-sm text-[color:var(--app-muted)]">
                    Modo solo imagen activo. Los campos de texto, estilo visual, variante y botón se ocultan porque esta promoción se renderizará solo como pieza gráfica.
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <x-input-label for="public_menu_promo_starts_at" :value="__('Inicio de vigencia (opcional)')" />
                        <x-text-input id="public_menu_promo_starts_at" x-model="generalStartsAt" wire:model="publicMenuPromoStartsAt" type="date" class="mt-1 block w-full" />
                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoStartsAt')" />
                    </div>
                    <div>
                        <x-input-label for="public_menu_promo_ends_at" :value="__('Fin de vigencia (opcional)')" />
                        <x-text-input id="public_menu_promo_ends_at" x-model="generalEndsAt" wire:model="publicMenuPromoEndsAt" type="date" class="mt-1 block w-full" />
                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoEndsAt')" />
                    </div>
                </div>

                <div x-cloak x-show="!generalImageOnly" class="rounded-[28px] border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/42 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-[color:var(--app-ink)]">Bloques informativos</p>
                            <p class="mt-1 max-w-2xl text-xs text-[color:var(--app-muted)]">Configura los dos bloques que aparecen debajo del contenido principal en el menú público: icono, texto superior y texto inferior.</p>
                            <div class="mt-3 inline-flex items-center gap-2 rounded-full border border-[color:var(--app-brand)]/18 bg-white/88 px-3 py-1.5 text-xs text-[color:var(--app-muted)]">
                                <iconify-icon icon="mdi:information-outline" class="text-base text-[color:var(--app-brand)]"></iconify-icon>
                                <span>¿Cómo funciona la reutilización de logos?</span>
                                <button
                                    type="button"
                                    x-on:click="showOpportunityGuideModal = true"
                                    class="inline-flex items-center gap-1 rounded-full bg-[color:var(--app-brand-soft)]/72 px-2.5 py-1 font-semibold text-[color:var(--app-brand-deep)] transition hover:bg-[color:var(--app-brand-soft)]"
                                >
                                    Ver ayuda
                                </button>
                            </div>
                        </div>
                        <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-muted)]">Menu publico</span>
                    </div>

                    <div class="mt-4 grid gap-4 lg:grid-cols-2">
                        <div class="rounded-[24px] border border-[color:var(--app-stroke)] bg-white/88 p-4">
                            <p class="text-sm font-semibold text-[color:var(--app-ink)]">Bloque 1</p>
                            <div class="mt-3 space-y-3">
                                <div>
                                    <x-input-label for="public_menu_promo_opportunity_primary_icon" :value="__('Logo / icono')" />
                                    <select id="public_menu_promo_opportunity_primary_icon" x-model="generalOpportunityPrimaryIcon" wire:model="publicMenuPromoOpportunityPrimaryIcon" class="app-input mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] px-4 py-3 text-sm text-[color:var(--app-ink)]">
                                        @foreach($promotionOpportunityIconOptions as $iconKey => $iconOption)
                                            <option value="{{ $iconKey }}">{{ $iconOption['label'] }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoOpportunityPrimaryIcon')" />
                                </div>
                                <div>
                                    <x-input-label for="public_menu_promo_opportunity_primary_upload" :value="__('Subir logo personalizado')" />
                                    <input x-ref="primaryOpportunityUpload" id="public_menu_promo_opportunity_primary_upload" wire:model="publicMenuPromoOpportunityPrimaryUpload" x-on:change="onPreviewOpportunityIconChange('primary', $event)" type="file" accept="image/*" class="mt-1 block w-full text-sm text-[color:var(--app-muted)] file:mr-4 file:rounded-2xl file:border-0 file:bg-[color:var(--app-brand-soft)] file:px-4 file:py-2 file:text-sm file:font-medium file:text-[color:var(--app-brand-deep)] hover:file:bg-[rgba(29,99,201,0.18)]" />
                                    <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoOpportunityPrimaryUpload')" />
                                    <p class="mt-2 text-xs text-[color:var(--app-muted)]">
                                        @if($supportsOpportunityIconNormalization)
                                            Se adapta automaticamente a un formato estandar cuadrado para mantener consistencia visual.
                                        @else
                                            Este servidor no tiene la extension GD activa. El logo se guardará tal cual y se ajustará visualmente desde CSS.
                                        @endif
                                    </p>
                                    @if(count($opportunityIconGallery) > 0)
                                        <div class="mt-3">
                                            <x-input-label for="public_menu_promo_opportunity_primary_gallery_path" :value="__('Reutilizar logo del restaurante')" />
                                            <select id="public_menu_promo_opportunity_primary_gallery_path" x-model="generalOpportunityPrimaryGalleryPath" wire:model="publicMenuPromoOpportunityPrimaryGalleryPath" x-on:change="onOpportunityGalleryChange('primary')" class="app-input mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] px-4 py-3 text-sm text-[color:var(--app-ink)]">
                                                <option value="">Sin reutilizar</option>
                                                @foreach($opportunityIconGallery as $galleryItem)
                                                    <option value="{{ $galleryItem['path'] }}">{{ $galleryItem['label'] }}</option>
                                                @endforeach
                                            </select>
                                            <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoOpportunityPrimaryGalleryPath')" />
                                        </div>
                                    @endif
                                    <div class="mt-3" x-show="currentPreviewOpportunityIconUrl('primary')">
                                        <x-input-label for="public_menu_promo_opportunity_primary_shape" :value="__('Forma del logo personalizado')" />
                                        <select id="public_menu_promo_opportunity_primary_shape" x-model="generalOpportunityPrimaryIconShape" wire:model="publicMenuPromoOpportunityPrimaryCustomIconShape" class="app-input mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] px-4 py-3 text-sm text-[color:var(--app-ink)]">
                                            @foreach($promotionOpportunityCustomIconShapeOptions as $shapeOption)
                                                <option value="{{ $shapeOption['key'] }}">{{ $shapeOption['label'] }}</option>
                                            @endforeach
                                        </select>
                                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoOpportunityPrimaryCustomIconShape')" />
                                    </div>
                                    <label class="mt-3 inline-flex items-center gap-2 text-sm text-[color:var(--app-ink)]/84" x-show="currentPreviewOpportunityIconUrl('primary')">
                                        <input type="checkbox" x-model="generalRemoveOpportunityPrimaryCustomIcon" wire:model="removeOpportunityPrimaryCustomIcon" class="rounded border-[color:var(--app-stroke)] text-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.18)]">
                                        Quitar logo personalizado
                                    </label>
                                </div>
                                <div>
                                    <x-input-label for="public_menu_promo_opportunity_primary_label" :value="__('Texto superior')" />
                                    <x-text-input id="public_menu_promo_opportunity_primary_label" x-model="generalOpportunityPrimaryLabel" wire:model="publicMenuPromoOpportunityPrimaryLabel" type="text" class="mt-1 block w-full" placeholder="Ej: Oferta" />
                                    <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoOpportunityPrimaryLabel')" />
                                </div>
                                <div>
                                    <x-input-label for="public_menu_promo_opportunity_primary_value" :value="__('Texto inferior')" />
                                    <x-text-input id="public_menu_promo_opportunity_primary_value" x-model="generalOpportunityPrimaryValue" wire:model="publicMenuPromoOpportunityPrimaryValue" type="text" class="mt-1 block w-full" placeholder="Ej: Combo del día" />
                                    <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoOpportunityPrimaryValue')" />
                                </div>
                            </div>
                        </div>

                        <div class="rounded-[24px] border border-[color:var(--app-stroke)] bg-white/88 p-4">
                            <p class="text-sm font-semibold text-[color:var(--app-ink)]">Bloque 2</p>
                            <div class="mt-3 space-y-3">
                                <div>
                                    <x-input-label for="public_menu_promo_opportunity_secondary_icon" :value="__('Logo / icono')" />
                                    <select id="public_menu_promo_opportunity_secondary_icon" x-model="generalOpportunitySecondaryIcon" wire:model="publicMenuPromoOpportunitySecondaryIcon" class="app-input mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] px-4 py-3 text-sm text-[color:var(--app-ink)]">
                                        @foreach($promotionOpportunityIconOptions as $iconKey => $iconOption)
                                            <option value="{{ $iconKey }}">{{ $iconOption['label'] }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoOpportunitySecondaryIcon')" />
                                </div>
                                <div>
                                    <x-input-label for="public_menu_promo_opportunity_secondary_upload" :value="__('Subir logo personalizado')" />
                                    <input x-ref="secondaryOpportunityUpload" id="public_menu_promo_opportunity_secondary_upload" wire:model="publicMenuPromoOpportunitySecondaryUpload" x-on:change="onPreviewOpportunityIconChange('secondary', $event)" type="file" accept="image/*" class="mt-1 block w-full text-sm text-[color:var(--app-muted)] file:mr-4 file:rounded-2xl file:border-0 file:bg-[color:var(--app-brand-soft)] file:px-4 file:py-2 file:text-sm file:font-medium file:text-[color:var(--app-brand-deep)] hover:file:bg-[rgba(29,99,201,0.18)]" />
                                    <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoOpportunitySecondaryUpload')" />
                                    <p class="mt-2 text-xs text-[color:var(--app-muted)]">
                                        @if($supportsOpportunityIconNormalization)
                                            Se adapta automaticamente a un formato estandar cuadrado para mantener consistencia visual.
                                        @else
                                            Este servidor no tiene la extension GD activa. El logo se guardará tal cual y se ajustará visualmente desde CSS.
                                        @endif
                                    </p>
                                    @if(count($opportunityIconGallery) > 0)
                                        <div class="mt-3">
                                            <x-input-label for="public_menu_promo_opportunity_secondary_gallery_path" :value="__('Reutilizar logo del restaurante')" />
                                            <select id="public_menu_promo_opportunity_secondary_gallery_path" x-model="generalOpportunitySecondaryGalleryPath" wire:model="publicMenuPromoOpportunitySecondaryGalleryPath" x-on:change="onOpportunityGalleryChange('secondary')" class="app-input mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] px-4 py-3 text-sm text-[color:var(--app-ink)]">
                                                <option value="">Sin reutilizar</option>
                                                @foreach($opportunityIconGallery as $galleryItem)
                                                    <option value="{{ $galleryItem['path'] }}">{{ $galleryItem['label'] }}</option>
                                                @endforeach
                                            </select>
                                            <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoOpportunitySecondaryGalleryPath')" />
                                        </div>
                                    @endif
                                    <div class="mt-3" x-show="currentPreviewOpportunityIconUrl('secondary')">
                                        <x-input-label for="public_menu_promo_opportunity_secondary_shape" :value="__('Forma del logo personalizado')" />
                                        <select id="public_menu_promo_opportunity_secondary_shape" x-model="generalOpportunitySecondaryIconShape" wire:model="publicMenuPromoOpportunitySecondaryCustomIconShape" class="app-input mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] px-4 py-3 text-sm text-[color:var(--app-ink)]">
                                            @foreach($promotionOpportunityCustomIconShapeOptions as $shapeOption)
                                                <option value="{{ $shapeOption['key'] }}">{{ $shapeOption['label'] }}</option>
                                            @endforeach
                                        </select>
                                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoOpportunitySecondaryCustomIconShape')" />
                                    </div>
                                    <label class="mt-3 inline-flex items-center gap-2 text-sm text-[color:var(--app-ink)]/84" x-show="currentPreviewOpportunityIconUrl('secondary')">
                                        <input type="checkbox" x-model="generalRemoveOpportunitySecondaryCustomIcon" wire:model="removeOpportunitySecondaryCustomIcon" class="rounded border-[color:var(--app-stroke)] text-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.18)]">
                                        Quitar logo personalizado
                                    </label>
                                </div>
                                <div>
                                    <x-input-label for="public_menu_promo_opportunity_secondary_label" :value="__('Texto superior')" />
                                    <x-text-input id="public_menu_promo_opportunity_secondary_label" x-model="generalOpportunitySecondaryLabel" wire:model="publicMenuPromoOpportunitySecondaryLabel" type="text" class="mt-1 block w-full" placeholder="Ej: Oportunidad" />
                                    <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoOpportunitySecondaryLabel')" />
                                </div>
                                <div>
                                    <x-input-label for="public_menu_promo_opportunity_secondary_value" :value="__('Texto inferior')" />
                                    <x-text-input id="public_menu_promo_opportunity_secondary_value" x-model="generalOpportunitySecondaryValue" wire:model="publicMenuPromoOpportunitySecondaryValue" type="text" class="mt-1 block w-full" placeholder="Ej: Válida del 01/04/2026 al 15/04/2026" />
                                    <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoOpportunitySecondaryValue')" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    x-cloak
                    x-show="showOpportunityGuideModal"
                    x-on:click.self="showOpportunityGuideModal = false"
                    x-on:keydown.escape.window="showOpportunityGuideModal = false"
                    class="menu-modal-overlay"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="opportunity-guide-modal-title"
                >
                    <div class="menu-modal-card menu-modal-card-wide">
                        <div class="menu-modal-head">
                            <div class="flex items-start gap-3">
                                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[color:var(--app-brand-soft)]/72 text-[color:var(--app-brand-deep)]">
                                    <iconify-icon icon="mdi:information-outline" class="text-[22px]"></iconify-icon>
                                </span>
                                <div>
                                    <p class="menu-eyebrow">Ayuda</p>
                                    <h3 id="opportunity-guide-modal-title" class="menu-modal-title">Cómo reutilizar un logo</h3>
                                    <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Sube el logo una sola vez en cualquier promoción y guárdalo. Después podrás seleccionarlo desde “Reutilizar logo del restaurante” en otra promoción, sin volver a subir el archivo.</p>
                                </div>
                            </div>
                            <button type="button" x-on:click="showOpportunityGuideModal = false" class="menu-modal-close">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <div class="grid gap-3 lg:grid-cols-3">
                            <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/38 p-4">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-brand)]">Paso 1</p>
                                <p class="mt-2 text-sm font-medium text-[color:var(--app-ink)]">Sube y guarda</p>
                                <p class="mt-1 text-xs leading-5 text-[color:var(--app-muted)]">Usa “Subir logo personalizado” y guarda la promoción para que el logo entre en la galería del restaurante.</p>
                            </div>
                            <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/38 p-4">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-brand)]">Paso 2</p>
                                <p class="mt-2 text-sm font-medium text-[color:var(--app-ink)]">Reutiliza en otra promo</p>
                                <p class="mt-1 text-xs leading-5 text-[color:var(--app-muted)]">En otra promoción, abre el selector “Reutilizar logo del restaurante” y elige uno de los logos ya guardados.</p>
                            </div>
                            <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/38 p-4">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-brand)]">Paso 3</p>
                                <p class="mt-2 text-sm font-medium text-[color:var(--app-ink)]">Ajusta solo la presentación</p>
                                <p class="mt-1 text-xs leading-5 text-[color:var(--app-muted)]">Puedes cambiar la forma visual y los textos de cada bloque sin duplicar el archivo original.</p>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2 text-[11px] font-medium">
                            <span class="rounded-full border border-[color:var(--app-stroke)] bg-white/88 px-3 py-1 text-[color:var(--app-muted)]">Un mismo logo puede usarse en varias promociones</span>
                            <span class="rounded-full border border-[color:var(--app-stroke)] bg-white/88 px-3 py-1 text-[color:var(--app-muted)]">La forma visual puede ser distinta en cada bloque</span>
                            <span class="rounded-full border border-[color:var(--app-stroke)] bg-white/88 px-3 py-1 text-[color:var(--app-muted)]">Si otra promoción lo usa, el archivo no se borra</span>
                        </div>

                        <div class="menu-modal-actions">
                            <button type="button" x-on:click="showOpportunityGuideModal = false" class="app-primary-btn flex-1 justify-center">Entendido</button>
                        </div>
                    </div>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <x-input-label for="public_menu_promo_display_mode" :value="__('Tipo de campaña')" />
                        <select id="public_menu_promo_display_mode" x-model="generalDisplayMode" wire:model="publicMenuPromoDisplayMode" class="app-input mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] px-4 py-3 text-sm text-[color:var(--app-ink)]">
                            <option value="inline">Bloque antes de categorías</option>
                            <option value="strip">Franja fija destacada</option>
                            <option value="popup">Popup al abrir la carta</option>
                            <option value="category">Promoción por categoría</option>
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoDisplayMode')" />
                    </div>

                    <div x-cloak x-show="generalDisplayMode === 'category'">
                        <x-input-label for="public_menu_promo_category_id" :value="__('Categoría objetivo (si aplica)')" />
                        <select id="public_menu_promo_category_id" x-model="generalCategoryId" wire:model="publicMenuPromoCategoryId" class="app-input mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] px-4 py-3 text-sm text-[color:var(--app-ink)]">
                            <option value="">Sin categoría específica</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">Usa esta opción para insertar la promoción justo antes de una categoría concreta.</p>
                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoCategoryId')" />
                    </div>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div x-cloak x-show="!generalImageOnly">
                            <x-input-label for="public_menu_promo_cta_label" :value="__('Texto del botón (opcional)')" />
                            <x-text-input id="public_menu_promo_cta_label" x-model="generalCtaLabel" wire:model="publicMenuPromoCtaLabel" type="text" class="mt-1 block w-full" placeholder="Ej: Reservar ahora" />
                            <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoCtaLabel')" />
                    </div>
                    <div>
                        <x-input-label for="public_menu_promo_is_active" :value="__('Estado de la promoción')" />
                        <label class="mt-3 inline-flex items-center gap-3 text-sm text-[color:var(--app-ink)]">
                            <input id="public_menu_promo_is_active" type="checkbox" x-model="generalIsActive" wire:model="publicMenuPromoIsActive" class="rounded border-[color:var(--app-stroke)] text-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.18)]">
                            Visible para clientes si además está dentro de la vigencia.
                        </label>
                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoIsActive')" />
                    </div>
                </div>

                <div x-cloak x-show="!generalImageOnly">
                        <x-input-label for="public_menu_promo_cta_url" :value="__('URL del botón (opcional)')" />
                        <x-text-input id="public_menu_promo_cta_url" x-model="generalCtaUrl" wire:model="publicMenuPromoCtaUrl" type="url" class="mt-1 block w-full" placeholder="https://..." />
                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoCtaUrl')" />
                </div>

                <div>
                <x-input-label for="public_menu_promo_image" :value="__('Imagen promocional (opcional)')" />
                @if($selectedPromotionId && !$removePromoImage && optional($promotions->firstWhere('id', $selectedPromotionId))->image_path)
                    <div class="mt-2 mb-2 flex items-center gap-4">
                        <img src="{{ asset('storage/'.optional($promotions->firstWhere('id', $selectedPromotionId))->image_path) }}" alt="Promoción pública" class="h-20 w-28 rounded-2xl border border-[color:var(--app-stroke)] bg-white object-cover p-1">
                        <label class="inline-flex items-center gap-2 text-sm text-[color:var(--app-ink)]/84">
                            <input type="checkbox" x-model="generalRemovePromoImage" wire:model="removePromoImage" class="rounded border-[color:var(--app-stroke)] text-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.18)]">
                            Quitar imagen promocional actual
                        </label>
                    </div>
                @endif
                <input id="public_menu_promo_image" wire:model="promoImage" x-on:change="onPreviewImageChange($event)" type="file" accept="image/*" class="mt-1 block w-full text-sm text-[color:var(--app-muted)] file:mr-4 file:rounded-2xl file:border-0 file:bg-[color:var(--app-brand-soft)] file:px-4 file:py-2 file:text-sm file:font-medium file:text-[color:var(--app-brand-deep)] hover:file:bg-[rgba(29,99,201,0.18)]" />
                <x-input-error class="mt-2" :messages="$errors->get('promoImage')" />
                <p x-cloak x-show="!generalImageOnly" class="mt-2 text-xs text-[color:var(--app-muted)]">En promociones normales la imagen funciona como apoyo visual del bloque. El formato y la guía de dimensiones solo se usan cuando la promoción se publica como pieza gráfica de solo imagen.</p>

                @if($carouselConstraint && $showImageFormatTools)
                    <div class="mt-3 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
                        Este bloque ya tiene {{ $carouselConstraint['count'] }} promoción{{ $carouselConstraint['count'] === 1 ? '' : 'es' }} y el carrusel quedó fijado como <span class="font-semibold">{{ $carouselConstraint['label'] }}</span>. No se mezclarán formatos distintos en la misma zona.
                    </div>
                @endif

                @if($showImageFormatTools)
                <div class="mt-3 rounded-2xl border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/55 px-4 py-3 text-sm text-[color:var(--app-muted)]">
                    <p class="font-semibold text-[color:var(--app-ink)]">Guía de dimensiones</p>
                    <p class="mt-2">{{ $promoImageRecommendation }}</p>
                    @if($promoImageWidth && $promoImageHeight)
                        <p class="mt-2">Imagen actual: {{ number_format($promoImageWidth, 0, ',', '.') }} x {{ number_format($promoImageHeight, 0, ',', '.') }} px.</p>
                    @endif
                    <p class="mt-2 text-xs">Deja un margen seguro interior del 10% al 15% para evitar cortes visuales en el carrusel y en las variantes con recorte.</p>
                </div>
                @endif

                @if($promoImageWarning && $showImageFormatTools)
                    <div class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        {{ $promoImageWarning }}
                    </div>
                @endif

                <div x-cloak x-show="generalImageOnly" class="mt-4 space-y-4">
                    <div>
                        <x-input-label :value="__('Formato de imagen')" />
                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">Elige cómo quieres mostrar la pieza visual dentro de la promoción.</p>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <button type="button" x-on:click="generalImageFrame = 'landscape'" @disabled($disableLandscapeFrame) x-bind:aria-pressed="generalImageFrame === 'landscape'" x-bind:class="generalImageFrame === 'landscape' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/45 shadow-[0_16px_28px_rgba(29,99,201,0.12)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40'" class="cursor-pointer rounded-2xl border p-4 text-left transition disabled:cursor-not-allowed disabled:opacity-50">
                                <div class="overflow-hidden rounded-[20px] border border-[color:var(--app-stroke)] bg-[linear-gradient(135deg,rgba(15,118,110,0.1),rgba(37,99,235,0.12))]">
                                    <div class="aspect-[16/9] w-full p-3">
                                        <div class="flex h-full items-end rounded-[16px] bg-[linear-gradient(135deg,#0f766e,#1d4ed8)] p-3">
                                            <div class="h-3 w-24 rounded-full bg-white/85"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-3 flex items-center justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold text-[color:var(--app-ink)]">Horizontal</p>
                                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">Ideal para banners, piezas panorámicas o promos anchas.</p>
                                    </div>
                                    <span x-bind:class="generalImageFrame === 'landscape' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand)] text-white' : 'border-[color:var(--app-stroke)] bg-white text-transparent'" class="inline-flex h-5 w-5 items-center justify-center rounded-full border">•</span>
                                </div>
                            </button>

                            <button type="button" x-on:click="generalImageFrame = 'square'" @disabled($disableSquareFrame) x-bind:aria-pressed="generalImageFrame === 'square'" x-bind:class="generalImageFrame === 'square' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/45 shadow-[0_16px_28px_rgba(29,99,201,0.12)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40'" class="cursor-pointer rounded-2xl border p-4 text-left transition disabled:cursor-not-allowed disabled:opacity-50">
                                <div class="overflow-hidden rounded-[20px] border border-[color:var(--app-stroke)] bg-[linear-gradient(135deg,rgba(190,24,93,0.08),rgba(124,58,237,0.1))]">
                                    <div class="aspect-square w-full p-4">
                                        <div class="flex h-full items-end rounded-[16px] bg-[linear-gradient(135deg,#be185d,#7c3aed)] p-3">
                                            <div class="h-3 w-16 rounded-full bg-white/85"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-3 flex items-center justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold text-[color:var(--app-ink)]">Cuadrado</p>
                                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">Funciona mejor para promos compactas, flyers o piezas centradas.</p>
                                    </div>
                                    <span x-bind:class="generalImageFrame === 'square' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand)] text-white' : 'border-[color:var(--app-stroke)] bg-white text-transparent'" class="inline-flex h-5 w-5 items-center justify-center rounded-full border">•</span>
                                </div>
                            </button>
                        </div>
                        <input type="hidden" x-model="generalImageFrame" wire:model="publicMenuPromoImageFrame">
                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoImageFrame')" />
                        @if($disableLandscapeFrame || $disableSquareFrame)
                            <p class="mt-2 text-xs font-medium text-sky-800">Este carrusel ya está fijado como {{ $carouselConstraint['label'] }}. Solo se muestran formatos compatibles en esta zona.</p>
                        @endif
                    </div>

                </div>

                @if($showBannerBackgroundWarning)
                    <div class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        Activa esta opción solo si la promoción tiene una imagen cargada. Ahora mismo el bloque seguirá usando el estilo normal porque no hay imagen disponible.
                    </div>
                @endif

                @if($showImageOnlyWarning)
                    <div class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        El modo solo imagen necesita una imagen cargada. Si guardas ahora, la promoción no tendrá contenido visible.
                    </div>
                @endif

                </div>
            </div>

            <div x-show="editorTab === 'application'" x-cloak class="space-y-6">
                <div class="rounded-[28px] border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/45 p-5">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-[color:var(--app-ink)]">Regla operativa</p>
                            <p class="mt-1 max-w-2xl text-xs text-[color:var(--app-muted)]">Conecta esta campaña visual con una promoción automática real para pedidos en autoservicio, mesero y recálculo de órdenes. La regla vive en una tabla independiente y se vincula opcionalmente a esta promoción pública.</p>
                        </div>
                        <label class="inline-flex items-center gap-3 text-sm font-medium text-[color:var(--app-ink)]">
                            <input type="checkbox" x-model="operationalEnabled" wire:model="operationalPromoEnabled" class="rounded border-[color:var(--app-stroke)] text-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.18)]">
                            Activar aplicación automática
                        </label>
                    </div>

                    <div x-show="operationalEnabled" x-cloak class="mt-5 space-y-5">
                        <div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <x-input-label for="operational_promo_name" :value="__('Nombre interno de la regla')" />
                                <x-text-input id="operational_promo_name" x-model="operationalName" wire:model="operationalPromoName" type="text" class="mt-1 block w-full" placeholder="Ej: Happy hour bebidas" />
                                <x-input-error class="mt-2" :messages="$errors->get('operationalPromoName')" />
                            </div>
                            <div>
                                <x-input-label for="operational_promo_is_active" :value="__('Estado operativo')" />
                                <label class="mt-3 inline-flex items-center gap-3 text-sm text-[color:var(--app-ink)]">
                                    <input id="operational_promo_is_active" type="checkbox" x-model="operationalIsActive" wire:model="operationalPromoIsActive" class="rounded border-[color:var(--app-stroke)] text-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.18)]">
                                    Lista para aplicarse automáticamente.
                                </label>
                            </div>
                        </div>

                        <div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <x-input-label for="operational_promo_mechanic" :value="__('Mecánica promocional')" />
                                <select id="operational_promo_mechanic" x-model="operationalMechanic" wire:model="operationalPromoMechanic" class="app-input mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] px-4 py-3 text-sm text-[color:var(--app-ink)]">
                                    @foreach($operationalPromotionMechanicOptions as $mechanicKey => $mechanicLabel)
                                        <option value="{{ $mechanicKey }}">{{ $mechanicLabel }}</option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('operationalPromoMechanic')" />
                            </div>
                            <div>
                                <x-input-label for="operational_promo_scope_type" :value="__('Dónde aplica')" />
                                <select id="operational_promo_scope_type" x-model="operationalScopeType" wire:model="operationalPromoScopeType" class="app-input mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] px-4 py-3 text-sm text-[color:var(--app-ink)]">
                                    @foreach($operationalPromotionScopeOptions as $scopeKey => $scopeLabel)
                                        @if($scopeKey !== 'product' && $operationalPromoMechanic === \App\Models\OrderPromotion::MECHANIC_BUY_X_PAY_Y)
                                            @continue
                                        @endif
                                        <option value="{{ $scopeKey }}">{{ $scopeLabel }}</option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('operationalPromoScopeType')" />
                            </div>
                            <div x-show="operationalScopeType === 'category' && operationalMechanic === 'discount'" x-cloak>
                                <x-input-label for="operational_promo_category_id" :value="__('Categoría operativa')" />
                                <select id="operational_promo_category_id" x-model="operationalCategoryId" wire:model="operationalPromoCategoryId" class="app-input mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] px-4 py-3 text-sm text-[color:var(--app-ink)]">
                                    <option value="">Selecciona una categoría</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('operationalPromoCategoryId')" />
                            </div>
                            <div x-show="operationalScopeType === 'product'" x-cloak>
                                <x-input-label for="operational_promo_product_id" :value="__('Producto operativo')" />
                                <select id="operational_promo_product_id" x-model="operationalProductId" wire:model="operationalPromoProductId" class="app-input mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] px-4 py-3 text-sm text-[color:var(--app-ink)]">
                                    <option value="">Selecciona un producto</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('operationalPromoProductId')" />
                            </div>
                        </div>

                        <div x-show="operationalMechanic === 'discount'" x-cloak class="grid gap-5 md:grid-cols-3">
                            <div>
                                <x-input-label for="operational_promo_discount_type" :value="__('Tipo de descuento')" />
                                <select id="operational_promo_discount_type" x-model="operationalDiscountType" wire:model="operationalPromoDiscountType" class="app-input mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] px-4 py-3 text-sm text-[color:var(--app-ink)]">
                                    @foreach($operationalPromotionDiscountTypeOptions as $discountTypeKey => $discountTypeLabel)
                                        <option value="{{ $discountTypeKey }}">{{ $discountTypeLabel }}</option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('operationalPromoDiscountType')" />
                            </div>
                            <div>
                                <x-input-label for="operational_promo_discount_value" :value="__('Valor')" />
                                <x-text-input id="operational_promo_discount_value" x-model="operationalDiscountValue" wire:model="operationalPromoDiscountValue" type="number" step="0.01" min="0.01" class="mt-1 block w-full" placeholder="10" />
                                <x-input-error class="mt-2" :messages="$errors->get('operationalPromoDiscountValue')" />
                            </div>
                            <div>
                                <x-input-label for="operational_promo_minimum_subtotal" :value="__('Monto mínimo de orden (opcional)')" />
                                <x-text-input id="operational_promo_minimum_subtotal" x-model="operationalMinimumSubtotal" wire:model="operationalPromoMinimumSubtotal" type="number" step="0.01" min="0" class="mt-1 block w-full" placeholder="0.00" />
                                <x-input-error class="mt-2" :messages="$errors->get('operationalPromoMinimumSubtotal')" />
                            </div>
                        </div>

                        <div x-show="operationalMechanic === 'buy_x_pay_y'" x-cloak class="space-y-4">
                            <div class="grid gap-5 md:grid-cols-3">
                                <div>
                                    <x-input-label for="operational_promo_trigger_quantity" :value="__('Lleva')" />
                                    <x-text-input id="operational_promo_trigger_quantity" x-model="operationalTriggerQuantity" wire:model="operationalPromoTriggerQuantity" type="number" min="2" max="99" class="mt-1 block w-full" placeholder="3" />
                                    <x-input-error class="mt-2" :messages="$errors->get('operationalPromoTriggerQuantity')" />
                                </div>
                                <div>
                                    <x-input-label for="operational_promo_charged_quantity" :value="__('Paga')" />
                                    <x-text-input id="operational_promo_charged_quantity" x-model="operationalChargedQuantity" wire:model="operationalPromoChargedQuantity" type="number" min="1" class="mt-1 block w-full" placeholder="2" />
                                    <x-input-error class="mt-2" :messages="$errors->get('operationalPromoChargedQuantity')" />
                                </div>
                                <div>
                                    <x-input-label for="operational_promo_minimum_subtotal_pack" :value="__('Monto mínimo de orden (opcional)')" />
                                    <x-text-input id="operational_promo_minimum_subtotal_pack" x-model="operationalMinimumSubtotal" wire:model="operationalPromoMinimumSubtotal" type="number" step="0.01" min="0" class="mt-1 block w-full" placeholder="0.00" />
                                    <x-input-error class="mt-2" :messages="$errors->get('operationalPromoMinimumSubtotal')" />
                                </div>
                            </div>

                            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                La versión inicial de esta mecánica funciona sobre un producto específico. Ejemplo: lleva 3, paga 2 en un mismo producto.
                            </div>
                        </div>

                        <div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <x-input-label for="operational_promo_start_time" :value="__('Hora de inicio (opcional)')" />
                                <x-text-input id="operational_promo_start_time" x-model="operationalStartTime" wire:model="operationalPromoStartTime" type="time" class="mt-1 block w-full" />
                                <x-input-error class="mt-2" :messages="$errors->get('operationalPromoStartTime')" />
                            </div>
                            <div>
                                <x-input-label for="operational_promo_end_time" :value="__('Hora de fin (opcional)')" />
                                <x-text-input id="operational_promo_end_time" x-model="operationalEndTime" wire:model="operationalPromoEndTime" type="time" class="mt-1 block w-full" />
                                <x-input-error class="mt-2" :messages="$errors->get('operationalPromoEndTime')" />
                            </div>
                        </div>

                        <div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <x-input-label for="operational_promo_starts_at" :value="__('Inicio operativo (opcional)')" />
                                <x-text-input id="operational_promo_starts_at" x-model="operationalStartsAt" wire:model="operationalPromoStartsAt" type="date" class="mt-1 block w-full" />
                                <x-input-error class="mt-2" :messages="$errors->get('operationalPromoStartsAt')" />
                            </div>
                            <div>
                                <x-input-label for="operational_promo_ends_at" :value="__('Fin operativo (opcional)')" />
                                <x-text-input id="operational_promo_ends_at" x-model="operationalEndsAt" wire:model="operationalPromoEndsAt" type="date" class="mt-1 block w-full" />
                                <x-input-error class="mt-2" :messages="$errors->get('operationalPromoEndsAt')" />
                            </div>
                        </div>

                        <div class="rounded-2xl border border-dashed border-[color:var(--app-stroke)] bg-white/85 px-4 py-4 text-sm text-[color:var(--app-muted)]">
                            Esta configuración cubre descuentos automáticos por pedido completo, categoría o producto; y además una mecánica inicial de lleva X, paga Y para producto específico. Si varias reglas automáticas coinciden en una misma orden, el sistema conservará solo la más conveniente. Si desde caja revocas una automática, no se reemplazará por otra regla automática en esa orden. En caja seguirás pudiendo agregar o revocar descuentos manuales con motivo obligatorio.
                        </div>
                    </div>
                </div>
            </div>

            <div x-show="editorTab === 'appearance'" x-cloak class="space-y-6">
                @unless($publicMenuPromoImageOnly)
                    <div class="rounded-3xl border border-[color:var(--app-stroke)] bg-white/90 p-5 shadow-[0_18px_38px_rgba(15,23,42,0.06)] sm:p-6">
                        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/35 px-4 py-3">
                            <p class="text-sm text-[color:var(--app-muted)]">Aplica una base cromática a la promoción y luego ajusta forma, CTA, alineación o degradado sin que el preset te sobrescriba esos cambios.</p>
                            <button type="button" wire:click="resetPromotionAppearance" class="app-muted-btn gap-2 text-sm">
                                <iconify-icon icon="mdi:restore" class="text-lg"></iconify-icon>
                                Restablecer apariencia base
                            </button>
                        </div>

                        <div class="mb-6">
                            <div class="flex items-end justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-brand)]">Presets promocionales</p>
                                    <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">El preset solo cambia la base cromática. La forma de la promoción, el CTA, la alineación y los demás ajustes manuales se conservan.</p>
                                </div>
                                <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1 text-xs font-medium text-[color:var(--app-muted)]">{{ count($flatPromotionAppearancePresets) }} presets</span>
                            </div>

                            <div x-data class="mt-4 space-y-3">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <h4 class="text-sm font-semibold text-[color:var(--app-ink)]">Carrusel de estilos</h4>
                                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">Cada preset propone una dirección visual de color y fondo. El resto de controles quedan bajo tu edición manual.</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-muted)]">{{ count($flatPromotionAppearancePresets) }} estilos</span>
                                        <button type="button" x-on:click="$refs.presetTrack.scrollBy({ left: -320, behavior: 'smooth' })" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-[color:var(--app-stroke)] bg-white text-[color:var(--app-muted)] transition hover:border-[color:var(--app-brand)] hover:text-[color:var(--app-brand)]">
                                            <iconify-icon icon="mdi:chevron-left" class="text-lg"></iconify-icon>
                                        </button>
                                        <button type="button" x-on:click="$refs.presetTrack.scrollBy({ left: 320, behavior: 'smooth' })" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-[color:var(--app-stroke)] bg-white text-[color:var(--app-muted)] transition hover:border-[color:var(--app-brand)] hover:text-[color:var(--app-brand)]">
                                            <iconify-icon icon="mdi:chevron-right" class="text-lg"></iconify-icon>
                                        </button>
                                    </div>
                                </div>

                                <div class="flex flex-wrap gap-2 text-[11px] font-medium text-[color:var(--app-muted)]">
                                    <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1">General</span>
                                    <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1">Negocio</span>
                                </div>

                                <div wire:ignore x-ref="presetTrack" x-on:scroll.passive="presetCarouselOffset = $event.target.scrollLeft" class="flex snap-x snap-mandatory gap-3 overflow-x-auto pb-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                                    @foreach($flatPromotionAppearancePresets as $presetEntry)
                                        @php
                                            $presetKey = $presetEntry['key'];
                                            $preset = $presetEntry['preset'];
                                        @endphp
                                        <label
                                            wire:key="promotion-appearance-preset-{{ $presetKey }}"
                                            x-bind:class="appearanceSelectedPreset === '{{ $presetKey }}' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/22 shadow-[0_22px_40px_rgba(29,99,201,0.16)]' : 'border-[color:var(--app-stroke)] bg-white shadow-[0_14px_28px_rgba(15,23,42,0.06)] hover:-translate-y-0.5 hover:shadow-[0_18px_34px_rgba(15,23,42,0.1)]'"
                                            class="group w-[290px] shrink-0 snap-start overflow-hidden rounded-[26px] border text-left transition sm:w-[320px]"
                                        >
                                            <input type="radio" x-model="appearanceSelectedPreset" x-on:change="presetCarouselOffset = $refs.presetTrack.scrollLeft; applyAppearancePresetLocally('{{ $presetKey }}')" value="{{ $presetKey }}" class="sr-only">
                                            <div class="relative px-4 py-4" style="background: linear-gradient(160deg, {{ $preset['background_start'] }} 0%, {{ $preset['background_end'] }} 100%); color: {{ $resolveTextColor($preset['background_end']) }};">
                                                <div class="absolute inset-x-4 bottom-0 h-px" style="background: color-mix(in srgb, {{ $resolveTextColor($preset['background_end']) }} 18%, transparent 82%);"></div>
                                                <div class="flex items-start justify-between gap-3">
                                                    <div class="min-w-0">
                                                        <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.16em]" style="background: color-mix(in srgb, {{ $resolveTextColor($preset['background_end']) }} 14%, transparent 86%);">{{ $presetEntry['group_label'] }}</span>
                                                        <div class="mt-2 flex items-center gap-2">
                                                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-2xl border text-lg" style="border-color: color-mix(in srgb, {{ $resolveTextColor($preset['background_end']) }} 16%, transparent 84%); background: color-mix(in srgb, {{ $resolveTextColor($preset['background_end']) }} 10%, transparent 90%);">
                                                                <iconify-icon icon="{{ $preset['icon'] ?? 'mdi:palette-outline' }}"></iconify-icon>
                                                            </span>
                                                            <div class="min-w-0">
                                                                <p class="truncate text-sm font-semibold">{{ $preset['label'] }}</p>
                                                                <p class="mt-0.5 text-[11px] uppercase tracking-[0.18em] opacity-70">{{ $preset['theme_label'] }}</p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <span x-cloak x-show="appearanceSelectedPreset === '{{ $presetKey }}'" class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.16em]" style="background: color-mix(in srgb, {{ $resolveTextColor($preset['background_end']) }} 14%, transparent 86%);">
                                                        <iconify-icon icon="mdi:check-bold" class="text-sm"></iconify-icon>
                                                        Activo
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="min-h-[176px] px-4 py-4" style="background: linear-gradient(180deg, color-mix(in srgb, {{ $preset['background_start'] }} 88%, white 12%) 0%, color-mix(in srgb, {{ $preset['background_end'] }} 78%, white 22%) 100%);">
                                                <div class="flex h-full flex-col justify-between gap-4">
                                                    <div class="rounded-[22px] border px-3 py-3 shadow-sm" style="background: rgba(255,255,255,0.72); border-color: rgba(15,23,42,0.08); color: #0f172a;">
                                                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-stone-500">{{ $preset['variant_label'] }}</p>
                                                        <p class="mt-1 text-sm font-semibold text-stone-900">{{ $preset['description'] }}</p>
                                                        <p class="mt-2 text-[11px] font-medium uppercase tracking-[0.14em] text-stone-500">{{ $presetEntry['group_description'] }}</p>
                                                        <div class="mt-3 flex flex-wrap gap-2 text-[11px] font-medium text-stone-600">
                                                            <span class="rounded-full bg-stone-900/5 px-2.5 py-1">{{ $preset['theme_label'] }}</span>
                                                            <span class="rounded-full bg-stone-900/5 px-2.5 py-1">{{ $preset['variant_label'] }}</span>
                                                            <span class="rounded-full bg-stone-900/5 px-2.5 py-1">{{ $preset['cta_style_label'] }}</span>
                                                            <span class="rounded-full bg-stone-900/5 px-2.5 py-1">{{ $preset['decoration_style_label'] }}</span>
                                                        </div>
                                                    </div>

                                                    <div class="grid grid-cols-2 gap-2 text-[11px] font-mono text-stone-600">
                                                        <div class="rounded-2xl border border-stone-900/8 bg-white/55 px-3 py-2">
                                                            <p class="font-semibold uppercase tracking-[0.14em] text-stone-500">Inicio</p>
                                                            <p class="mt-1 truncate">{{ $preset['background_start'] }}</p>
                                                        </div>
                                                        <div class="rounded-2xl border border-stone-900/8 bg-white/55 px-3 py-2">
                                                            <p class="font-semibold uppercase tracking-[0.14em] text-stone-500">Final</p>
                                                            <p class="mt-1 truncate">{{ $preset['background_end'] }}</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-[28px] border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/42 p-5">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-[color:var(--app-ink)]">Forma de la promoción</p>
                                <p class="mt-1 max-w-2xl text-xs text-[color:var(--app-muted)]">Los presets ya definen la base visual y el tono cromático. Aquí eliges solo la forma en que se presenta la promoción dentro de la carta.</p>
                            </div>
                            <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-muted)]" x-text="`Base activa: ${appearanceThemeLabel()}`"></span>
                        </div>

                        <div class="mt-4 grid gap-3 lg:grid-cols-3">
                            <button type="button" x-on:click="appearanceVariant = 'spotlight'" x-bind:aria-pressed="appearanceVariant === 'spotlight'" x-bind:class="appearanceVariant === 'spotlight' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/35 shadow-[0_18px_30px_rgba(29,99,201,0.12)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_26px_rgba(15,23,42,0.06)]'" class="rounded-[24px] border p-4 text-left transition">
                                <div class="rounded-[20px] border border-[color:var(--app-stroke)] bg-[linear-gradient(135deg,rgba(255,255,255,0.96),rgba(220,252,231,0.72),rgba(219,234,254,0.82))] p-3 shadow-sm">
                                    <div class="space-y-2">
                                        <div class="h-3 w-24 rounded-full bg-slate-900/15"></div>
                                        <div class="h-3 w-full rounded-full bg-slate-900/10"></div>
                                        <div class="h-3 w-4/5 rounded-full bg-slate-900/10"></div>
                                        <div class="mt-3 flex items-center gap-2">
                                            <div class="h-8 w-24 rounded-2xl bg-slate-900/12"></div>
                                            <div class="h-8 w-16 rounded-2xl bg-white/70"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-3 flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold text-[color:var(--app-ink)]">Principal</p>
                                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">Bloque protagonista para destacar una oferta con imagen y texto en equilibrio.</p>
                                    </div>
                                    <span x-bind:class="appearanceVariant === 'spotlight' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand)] text-white' : 'border-[color:var(--app-stroke)] bg-white text-transparent'" class="inline-flex h-5 w-5 items-center justify-center rounded-full border">•</span>
                                </div>
                            </button>

                            <button type="button" x-on:click="appearanceVariant = 'split'" x-bind:aria-pressed="appearanceVariant === 'split'" x-bind:class="appearanceVariant === 'split' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/35 shadow-[0_18px_30px_rgba(29,99,201,0.12)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_26px_rgba(15,23,42,0.06)]'" class="rounded-[24px] border p-4 text-left transition">
                                <div class="grid grid-cols-[minmax(0,1fr)_92px] gap-3 rounded-[20px] border border-[color:var(--app-stroke)] bg-[linear-gradient(135deg,rgba(255,255,255,0.96),rgba(255,241,242,0.78),rgba(224,231,255,0.82))] p-3 shadow-sm">
                                    <div class="space-y-2">
                                        <div class="h-3 w-20 rounded-full bg-slate-900/15"></div>
                                        <div class="h-3 w-full rounded-full bg-slate-900/10"></div>
                                        <div class="h-3 w-3/4 rounded-full bg-slate-900/10"></div>
                                        <div class="h-8 w-24 rounded-2xl bg-slate-900/12"></div>
                                    </div>
                                    <div class="rounded-[16px] bg-white/72"></div>
                                </div>
                                <div class="mt-3 flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold text-[color:var(--app-ink)]">Dividida</p>
                                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">Separa mejor el contenido y la imagen para campañas con apoyo visual más fuerte.</p>
                                    </div>
                                    <span x-bind:class="appearanceVariant === 'split' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand)] text-white' : 'border-[color:var(--app-stroke)] bg-white text-transparent'" class="inline-flex h-5 w-5 items-center justify-center rounded-full border">•</span>
                                </div>
                            </button>

                            <button type="button" x-on:click="appearanceVariant = 'banner'" x-bind:aria-pressed="appearanceVariant === 'banner'" x-bind:class="appearanceVariant === 'banner' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/35 shadow-[0_18px_30px_rgba(29,99,201,0.12)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_26px_rgba(15,23,42,0.06)]'" class="rounded-[24px] border p-4 text-left transition">
                                <div class="rounded-[20px] border border-[color:var(--app-stroke)] bg-[linear-gradient(135deg,rgba(15,23,42,0.92),rgba(15,118,110,0.7),rgba(37,99,235,0.72))] p-3 shadow-sm">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="space-y-2">
                                            <div class="h-3 w-16 rounded-full bg-white/30"></div>
                                            <div class="h-3 w-32 rounded-full bg-white/22"></div>
                                        </div>
                                        <div class="h-8 w-20 rounded-2xl bg-white/18"></div>
                                    </div>
                                </div>
                                <div class="mt-3 flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold text-[color:var(--app-ink)]">Franja horizontal</p>
                                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">Compacta, rápida de leer y útil cuando quieres una pieza más corrida o una imagen de fondo.</p>
                                    </div>
                                    <span x-bind:class="appearanceVariant === 'banner' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand)] text-white' : 'border-[color:var(--app-stroke)] bg-white text-transparent'" class="inline-flex h-5 w-5 items-center justify-center rounded-full border">•</span>
                                </div>
                            </button>
                        </div>

                        <input type="hidden" x-model="appearanceVariant" wire:model="publicMenuPromoVariant">
                        <x-input-error class="mt-3" :messages="$errors->get('publicMenuPromoVariant')" />
                    </div>

                    <div class="grid gap-5 lg:grid-cols-2">
                        <div x-data class="rounded-[28px] border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/42 p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-[color:var(--app-ink)]">Estilo del botón</p>
                                    <p class="mt-1 text-xs text-[color:var(--app-muted)]">Ahora cada CTA tiene una mini muestra real para que el cambio se note sin mirar la preview.</p>
                                </div>
                                <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-muted)]">CTA</span>
                            </div>
                            <div class="mt-4 space-y-3">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-xs text-[color:var(--app-muted)]">Desliza para comparar estilos sin estirar las tarjetas.</p>
                                    <div class="flex items-center gap-2">
                                        <button type="button" x-on:click="$refs.ctaTrack.scrollBy({ left: -260, behavior: 'smooth' })" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-[color:var(--app-stroke)] bg-white text-[color:var(--app-muted)] transition hover:border-[color:var(--app-brand)] hover:text-[color:var(--app-brand)]">
                                            <iconify-icon icon="mdi:chevron-left" class="text-lg"></iconify-icon>
                                        </button>
                                        <button type="button" x-on:click="$refs.ctaTrack.scrollBy({ left: 260, behavior: 'smooth' })" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-[color:var(--app-stroke)] bg-white text-[color:var(--app-muted)] transition hover:border-[color:var(--app-brand)] hover:text-[color:var(--app-brand)]">
                                            <iconify-icon icon="mdi:chevron-right" class="text-lg"></iconify-icon>
                                        </button>
                                    </div>
                                </div>
                                <div x-ref="ctaTrack" class="flex snap-x snap-mandatory gap-3 overflow-x-auto pb-2 pr-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                                <button type="button" x-on:click="appearanceCtaStyle = 'solid'" x-bind:aria-pressed="appearanceCtaStyle === 'solid'" x-bind:class="appearanceCtaStyle === 'solid' ? 'border-[color:var(--app-brand)] bg-[linear-gradient(180deg,rgba(29,99,201,0.12),rgba(29,99,201,0.03))] shadow-[0_18px_34px_rgba(29,99,201,0.16)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_24px_rgba(15,23,42,0.06)]'" class="w-[232px] shrink-0 snap-start rounded-[24px] border p-4 text-left transition">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-semibold text-[color:var(--app-ink)]">Sólido</p>
                                            <p class="mt-1 text-xs text-[color:var(--app-muted)]">Más empuje comercial.</p>
                                        </div>
                                        <span x-bind:class="appearanceCtaStyle === 'solid' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand)] text-white' : 'border-[color:var(--app-stroke)] text-transparent'" class="inline-flex h-5 w-5 items-center justify-center rounded-full border">•</span>
                                    </div>
                                    <div class="mt-4 rounded-[20px] border border-[color:var(--app-stroke)] bg-[linear-gradient(135deg,rgba(255,255,255,0.95),rgba(219,234,254,0.82),rgba(220,252,231,0.74))] p-4">
                                        <div class="h-2.5 w-20 rounded-full bg-slate-900/12"></div>
                                        <div class="mt-2 h-2.5 w-28 rounded-full bg-slate-900/8"></div>
                                        <span class="mt-4 inline-flex rounded-2xl bg-[color:var(--app-brand)] px-4 py-2 text-sm font-semibold text-white shadow-[0_12px_24px_rgba(29,99,201,0.18)]">Reservar</span>
                                    </div>
                                </button>

                                <button type="button" x-on:click="appearanceCtaStyle = 'soft'" x-bind:aria-pressed="appearanceCtaStyle === 'soft'" x-bind:class="appearanceCtaStyle === 'soft' ? 'border-[color:var(--app-brand)] bg-[linear-gradient(180deg,rgba(29,99,201,0.12),rgba(29,99,201,0.03))] shadow-[0_18px_34px_rgba(29,99,201,0.16)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_24px_rgba(15,23,42,0.06)]'" class="w-[232px] shrink-0 snap-start rounded-[24px] border p-4 text-left transition">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-semibold text-[color:var(--app-ink)]">Suave</p>
                                            <p class="mt-1 text-xs text-[color:var(--app-muted)]">Más fino y moderno.</p>
                                        </div>
                                        <span x-bind:class="appearanceCtaStyle === 'soft' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand)] text-white' : 'border-[color:var(--app-stroke)] text-transparent'" class="inline-flex h-5 w-5 items-center justify-center rounded-full border">•</span>
                                    </div>
                                    <div class="mt-4 rounded-[20px] border border-[color:var(--app-stroke)] bg-[linear-gradient(135deg,rgba(255,255,255,0.95),rgba(241,245,249,0.9),rgba(224,231,255,0.68))] p-4">
                                        <div class="h-2.5 w-20 rounded-full bg-slate-900/12"></div>
                                        <div class="mt-2 h-2.5 w-28 rounded-full bg-slate-900/8"></div>
                                        <span class="mt-4 inline-flex rounded-2xl bg-[color:var(--app-brand-soft)]/70 px-4 py-2 text-sm font-semibold text-[color:var(--app-brand-deep)] ring-1 ring-[color:var(--app-brand)]/12">Reservar</span>
                                    </div>
                                </button>

                                <button type="button" x-on:click="appearanceCtaStyle = 'outline'" x-bind:aria-pressed="appearanceCtaStyle === 'outline'" x-bind:class="appearanceCtaStyle === 'outline' ? 'border-[color:var(--app-brand)] bg-[linear-gradient(180deg,rgba(29,99,201,0.12),rgba(29,99,201,0.03))] shadow-[0_18px_34px_rgba(29,99,201,0.16)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_24px_rgba(15,23,42,0.06)]'" class="w-[232px] shrink-0 snap-start rounded-[24px] border p-4 text-left transition">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-semibold text-[color:var(--app-ink)]">Outline</p>
                                            <p class="mt-1 text-xs text-[color:var(--app-muted)]">Más limpio y elegante.</p>
                                        </div>
                                        <span x-bind:class="appearanceCtaStyle === 'outline' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand)] text-white' : 'border-[color:var(--app-stroke)] text-transparent'" class="inline-flex h-5 w-5 items-center justify-center rounded-full border">•</span>
                                    </div>
                                    <div class="mt-4 rounded-[20px] border border-[color:var(--app-stroke)] bg-[linear-gradient(135deg,rgba(255,255,255,0.95),rgba(248,250,252,0.92),rgba(226,232,240,0.72))] p-4">
                                        <div class="h-2.5 w-20 rounded-full bg-slate-900/12"></div>
                                        <div class="mt-2 h-2.5 w-28 rounded-full bg-slate-900/8"></div>
                                        <span class="mt-4 inline-flex rounded-2xl border border-[color:var(--app-brand)] px-4 py-2 text-sm font-semibold text-[color:var(--app-brand)]">Reservar</span>
                                    </div>
                                </button>

                                <button type="button" x-on:click="appearanceCtaStyle = 'ghost'" x-bind:aria-pressed="appearanceCtaStyle === 'ghost'" x-bind:class="appearanceCtaStyle === 'ghost' ? 'border-[color:var(--app-brand)] bg-[linear-gradient(180deg,rgba(29,99,201,0.12),rgba(29,99,201,0.03))] shadow-[0_18px_34px_rgba(29,99,201,0.16)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_24px_rgba(15,23,42,0.06)]'" class="w-[232px] shrink-0 snap-start rounded-[24px] border p-4 text-left transition">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-semibold text-[color:var(--app-ink)]">Ghost</p>
                                            <p class="mt-1 text-xs text-[color:var(--app-muted)]">Más sutil y editorial.</p>
                                        </div>
                                        <span x-bind:class="appearanceCtaStyle === 'ghost' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand)] text-white' : 'border-[color:var(--app-stroke)] text-transparent'" class="inline-flex h-5 w-5 items-center justify-center rounded-full border">•</span>
                                    </div>
                                    <div class="mt-4 rounded-[20px] border border-[color:var(--app-stroke)] bg-[linear-gradient(135deg,rgba(255,255,255,0.95),rgba(241,245,249,0.92),rgba(226,232,240,0.72))] p-4">
                                        <div class="h-2.5 w-20 rounded-full bg-slate-900/12"></div>
                                        <div class="mt-2 h-2.5 w-28 rounded-full bg-slate-900/8"></div>
                                        <span class="mt-4 inline-flex rounded-2xl bg-slate-900/8 px-4 py-2 text-sm font-semibold text-slate-700">Reservar</span>
                                    </div>
                                </button>
                                </div>
                            </div>
                            <input type="hidden" x-model="appearanceCtaStyle" wire:model="publicMenuPromoCtaStyle">
                            <x-input-error class="mt-3" :messages="$errors->get('publicMenuPromoCtaStyle')" />
                        </div>

                        <div x-data class="rounded-[28px] border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/42 p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-[color:var(--app-ink)]">Alineación del contenido</p>
                                    <p class="mt-1 text-xs text-[color:var(--app-muted)]">Añadí una opción a la derecha y previews con distribución real del bloque.</p>
                                </div>
                                <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-muted)]">Layout</span>
                            </div>
                            <div class="mt-4 space-y-3">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-xs text-[color:var(--app-muted)]">Carrusel horizontal para mantener tarjetas compactas.</p>
                                    <div class="flex items-center gap-2">
                                        <button type="button" x-on:click="$refs.alignmentTrack.scrollBy({ left: -260, behavior: 'smooth' })" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-[color:var(--app-stroke)] bg-white text-[color:var(--app-muted)] transition hover:border-[color:var(--app-brand)] hover:text-[color:var(--app-brand)]">
                                            <iconify-icon icon="mdi:chevron-left" class="text-lg"></iconify-icon>
                                        </button>
                                        <button type="button" x-on:click="$refs.alignmentTrack.scrollBy({ left: 260, behavior: 'smooth' })" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-[color:var(--app-stroke)] bg-white text-[color:var(--app-muted)] transition hover:border-[color:var(--app-brand)] hover:text-[color:var(--app-brand)]">
                                            <iconify-icon icon="mdi:chevron-right" class="text-lg"></iconify-icon>
                                        </button>
                                    </div>
                                </div>
                                <div x-ref="alignmentTrack" class="grid auto-cols-[100%] grid-flow-col snap-x snap-mandatory gap-3 overflow-x-auto pb-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                                <button type="button" x-on:click="appearanceContentAlignment = 'left'" x-bind:aria-pressed="appearanceContentAlignment === 'left'" x-bind:class="appearanceContentAlignment === 'left' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/32 shadow-[0_18px_34px_rgba(29,99,201,0.14)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_24px_rgba(15,23,42,0.06)]'" class="min-w-0 snap-start rounded-[24px] border p-4 text-left transition">
                                    <div class="rounded-[20px] border border-[color:var(--app-stroke)] bg-white/88 p-4">
                                        <div class="space-y-2 text-left">
                                            <div class="h-2.5 w-14 rounded-full bg-slate-900/14"></div>
                                            <div class="h-2.5 w-24 rounded-full bg-slate-900/10"></div>
                                            <div class="h-8 w-20 rounded-2xl bg-slate-900/12"></div>
                                        </div>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-[color:var(--app-ink)]">Izquierda</p>
                                </button>

                                <button type="button" x-on:click="appearanceContentAlignment = 'center'" x-bind:aria-pressed="appearanceContentAlignment === 'center'" x-bind:class="appearanceContentAlignment === 'center' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/32 shadow-[0_18px_34px_rgba(29,99,201,0.14)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_24px_rgba(15,23,42,0.06)]'" class="min-w-0 snap-start rounded-[24px] border p-4 text-left transition">
                                    <div class="rounded-[20px] border border-[color:var(--app-stroke)] bg-white/88 p-4">
                                        <div class="space-y-2 text-center">
                                            <div class="mx-auto h-2.5 w-14 rounded-full bg-slate-900/14"></div>
                                            <div class="mx-auto h-2.5 w-24 rounded-full bg-slate-900/10"></div>
                                            <div class="mx-auto h-8 w-20 rounded-2xl bg-slate-900/12"></div>
                                        </div>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-[color:var(--app-ink)]">Centrado</p>
                                </button>

                                <button type="button" x-on:click="appearanceContentAlignment = 'right'" x-bind:aria-pressed="appearanceContentAlignment === 'right'" x-bind:class="appearanceContentAlignment === 'right' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/32 shadow-[0_18px_34px_rgba(29,99,201,0.14)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_24px_rgba(15,23,42,0.06)]'" class="min-w-0 snap-start rounded-[24px] border p-4 text-left transition">
                                    <div class="rounded-[20px] border border-[color:var(--app-stroke)] bg-white/88 p-4">
                                        <div class="space-y-2 text-right">
                                            <div class="ml-auto h-2.5 w-14 rounded-full bg-slate-900/14"></div>
                                            <div class="ml-auto h-2.5 w-24 rounded-full bg-slate-900/10"></div>
                                            <div class="ml-auto h-8 w-20 rounded-2xl bg-slate-900/12"></div>
                                        </div>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-[color:var(--app-ink)]">Derecha</p>
                                </button>

                                <button type="button" x-on:click="appearanceContentAlignment = 'apart'" x-bind:aria-pressed="appearanceContentAlignment === 'apart'" x-bind:class="appearanceContentAlignment === 'apart' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/32 shadow-[0_18px_34px_rgba(29,99,201,0.14)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_24px_rgba(15,23,42,0.06)]'" class="min-w-0 snap-start rounded-[24px] border p-4 text-left transition">
                                    <div class="rounded-[20px] border border-[color:var(--app-stroke)] bg-white/88 p-4">
                                        <div class="flex items-end justify-between gap-3">
                                            <div class="space-y-2">
                                                <div class="h-2.5 w-14 rounded-full bg-slate-900/14"></div>
                                                <div class="h-2.5 w-20 rounded-full bg-slate-900/10"></div>
                                            </div>
                                            <div class="h-8 w-16 rounded-2xl bg-slate-900/12"></div>
                                        </div>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-[color:var(--app-ink)]">Distribuido</p>
                                </button>
                                </div>
                            </div>
                            <input type="hidden" x-model="appearanceContentAlignment" wire:model="publicMenuPromoContentAlignment">
                            <x-input-error class="mt-3" :messages="$errors->get('publicMenuPromoContentAlignment')" />
                        </div>
                    </div>

                    <div class="grid gap-5 lg:grid-cols-2">
                        <div class="rounded-[28px] border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/42 p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-[color:var(--app-ink)]">Comportamiento de la imagen</p>
                                    <p class="mt-1 text-xs text-[color:var(--app-muted)]">También rehice estas tarjetas para que la diferencia entre cubrir y contener sea inmediata.</p>
                                </div>
                                <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-muted)]">Imagen</span>
                            </div>
                            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                <button type="button" x-on:click="appearanceImageFit = 'cover'" x-bind:aria-pressed="appearanceImageFit === 'cover'" x-bind:class="appearanceImageFit === 'cover' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/32 shadow-[0_18px_34px_rgba(29,99,201,0.14)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_24px_rgba(15,23,42,0.06)]'" class="rounded-[24px] border p-4 text-left transition">
                                    <div class="overflow-hidden rounded-[18px] border border-[color:var(--app-stroke)] bg-slate-100">
                                        <div class="aspect-[4/3] bg-[linear-gradient(135deg,#f97316,#fb7185,#818cf8)]"></div>
                                    </div>
                                    <div class="mt-3 flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-semibold text-[color:var(--app-ink)]">Cubrir</p>
                                            <p class="mt-1 text-xs text-[color:var(--app-muted)]">Llena el marco y recorta bordes.</p>
                                        </div>
                                        <span x-bind:class="appearanceImageFit === 'cover' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand)] text-white' : 'border-[color:var(--app-stroke)] text-transparent'" class="inline-flex h-5 w-5 items-center justify-center rounded-full border">•</span>
                                    </div>
                                </button>

                                <button type="button" x-on:click="appearanceImageFit = 'contain'" x-bind:aria-pressed="appearanceImageFit === 'contain'" x-bind:class="appearanceImageFit === 'contain' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/32 shadow-[0_18px_34px_rgba(29,99,201,0.14)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_24px_rgba(15,23,42,0.06)]'" class="rounded-[24px] border p-4 text-left transition">
                                    <div class="overflow-hidden rounded-[18px] border border-[color:var(--app-stroke)] bg-slate-100 p-4">
                                        <div class="aspect-[4/3] rounded-[14px] bg-[linear-gradient(135deg,#f97316,#fb7185,#818cf8)]"></div>
                                    </div>
                                    <div class="mt-3 flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-semibold text-[color:var(--app-ink)]">Contener</p>
                                            <p class="mt-1 text-xs text-[color:var(--app-muted)]">Muestra la imagen completa con aire.</p>
                                        </div>
                                        <span x-bind:class="appearanceImageFit === 'contain' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand)] text-white' : 'border-[color:var(--app-stroke)] text-transparent'" class="inline-flex h-5 w-5 items-center justify-center rounded-full border">•</span>
                                    </div>
                                </button>
                            </div>
                            <input type="hidden" x-model="appearanceImageFit" wire:model="publicMenuPromoImageFit">
                            <x-input-error class="mt-3" :messages="$errors->get('publicMenuPromoImageFit')" />
                        </div>

                        <div class="rounded-[28px] border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/42 p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-[color:var(--app-ink)]">Decoración opcional</p>
                                    <p class="mt-1 text-xs text-[color:var(--app-muted)]">Añadí una opción tipo glass y previews visibles para cada atmósfera.</p>
                                </div>
                                <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-muted)]">Mood</span>
                            </div>
                            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                <button type="button" x-on:click="appearanceDecorationStyle = 'none'" x-bind:aria-pressed="appearanceDecorationStyle === 'none'" x-bind:class="appearanceDecorationStyle === 'none' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/32 shadow-[0_18px_34px_rgba(29,99,201,0.14)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_24px_rgba(15,23,42,0.06)]'" class="rounded-[24px] border p-4 text-left transition">
                                    <div class="rounded-[20px] border border-[color:var(--app-stroke)] bg-white/90 p-4">
                                        <div class="h-3 w-20 rounded-full bg-slate-900/14"></div>
                                        <div class="mt-2 h-3 w-full rounded-full bg-slate-900/8"></div>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-[color:var(--app-ink)]">Limpio</p>
                                </button>

                                <button type="button" x-on:click="appearanceDecorationStyle = 'glow'" x-bind:aria-pressed="appearanceDecorationStyle === 'glow'" x-bind:class="appearanceDecorationStyle === 'glow' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/32 shadow-[0_18px_34px_rgba(29,99,201,0.14)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_24px_rgba(15,23,42,0.06)]'" class="rounded-[24px] border p-4 text-left transition">
                                    <div class="rounded-[20px] border border-sky-200/60 bg-[radial-gradient(circle_at_center,rgba(59,130,246,0.24),rgba(255,255,255,0.94)_58%,rgba(191,219,254,0.68)_100%)] p-4 shadow-[0_0_32px_rgba(59,130,246,0.16)]">
                                        <div class="h-3 w-20 rounded-full bg-sky-900/14"></div>
                                        <div class="mt-2 h-3 w-full rounded-full bg-sky-900/8"></div>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-[color:var(--app-ink)]">Glow</p>
                                </button>

                                <button type="button" x-on:click="appearanceDecorationStyle = 'glass'" x-bind:aria-pressed="appearanceDecorationStyle === 'glass'" x-bind:class="appearanceDecorationStyle === 'glass' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/32 shadow-[0_18px_34px_rgba(29,99,201,0.14)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_24px_rgba(15,23,42,0.06)]'" class="rounded-[24px] border p-4 text-left transition">
                                    <div class="rounded-[20px] border border-white/70 bg-[linear-gradient(135deg,rgba(255,255,255,0.65),rgba(255,255,255,0.28))] p-4 shadow-[inset_0_1px_0_rgba(255,255,255,0.8)] backdrop-blur-[10px]">
                                        <div class="h-3 w-20 rounded-full bg-slate-900/14"></div>
                                        <div class="mt-2 h-3 w-full rounded-full bg-slate-900/8"></div>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-[color:var(--app-ink)]">Glass</p>
                                </button>

                                <button type="button" x-on:click="appearanceDecorationStyle = 'outline'" x-bind:aria-pressed="appearanceDecorationStyle === 'outline'" x-bind:class="appearanceDecorationStyle === 'outline' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/32 shadow-[0_18px_34px_rgba(29,99,201,0.14)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_24px_rgba(15,23,42,0.06)]'" class="rounded-[24px] border p-4 text-left transition">
                                    <div class="rounded-[20px] border-2 border-slate-400/70 bg-white/90 p-4 ring-1 ring-slate-300/70">
                                        <div class="h-3 w-20 rounded-full bg-slate-900/14"></div>
                                        <div class="mt-2 h-3 w-full rounded-full bg-slate-900/8"></div>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-[color:var(--app-ink)]">Contorno</p>
                                </button>

                                <button type="button" x-on:click="appearanceDecorationStyle = 'pattern'" x-bind:aria-pressed="appearanceDecorationStyle === 'pattern'" x-bind:class="appearanceDecorationStyle === 'pattern' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/32 shadow-[0_18px_34px_rgba(29,99,201,0.14)]' : 'border-[color:var(--app-stroke)] bg-white hover:border-[color:var(--app-brand)]/40 hover:shadow-[0_14px_24px_rgba(15,23,42,0.06)]'" class="rounded-[24px] border p-4 text-left transition">
                                    <div class="rounded-[20px] border border-[color:var(--app-stroke)] bg-white/90 p-4" style="background-image: radial-gradient(circle at 1px 1px, rgba(15,23,42,0.12) 1px, transparent 0), linear-gradient(135deg, rgba(255,255,255,0.95), rgba(241,245,249,0.88), rgba(226,232,240,0.75)); background-size: 16px 16px, auto;">
                                        <div class="h-3 w-20 rounded-full bg-slate-900/14"></div>
                                        <div class="mt-2 h-3 w-full rounded-full bg-slate-900/8"></div>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-[color:var(--app-ink)]">Textura</p>
                                </button>
                            </div>
                            <input type="hidden" x-model="appearanceDecorationStyle" wire:model="publicMenuPromoDecorationStyle">
                            <x-input-error class="mt-3" :messages="$errors->get('publicMenuPromoDecorationStyle')" />
                        </div>
                    </div>

                    <div class="rounded-[28px] border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/42 p-5">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-[color:var(--app-ink)]">Fondo del bloque</p>
                                <p class="mt-1 text-xs text-[color:var(--app-muted)]">Disponible para variantes con fondo generado. Si activas una imagen de fondo o usas modo solo imagen, este degradado deja de aplicarse.</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="h-10 w-10 rounded-2xl border border-white/60 shadow-sm" x-bind:style="`background-image: linear-gradient(135deg, ${appearanceBackgroundColorStart}, ${appearanceBackgroundColorEnd});`"></span>
                                <span class="text-xs font-medium text-[color:var(--app-muted)]">Preview del degradado</span>
                            </div>
                        </div>

                        <div class="mt-5 grid gap-4 md:grid-cols-2">
                            <div>
                                <x-input-label for="public_menu_promo_background_color_start" :value="__('Color inicial')" />
                                <div class="mt-1 flex items-center gap-3">
                                    <input id="public_menu_promo_background_color_start" type="color" x-model="appearanceBackgroundColorStart" x-on:input="syncAppearancePresetSelection()" wire:model="publicMenuPromoBackgroundColorStart" x-bind:disabled="appearanceImageAsBackground" class="h-11 w-14 cursor-pointer rounded-2xl border border-[color:var(--app-stroke)] bg-white p-1 disabled:cursor-not-allowed disabled:opacity-50">
                                    <x-text-input x-model="appearanceBackgroundColorStart" x-on:input="syncAppearancePresetSelection()" wire:model="publicMenuPromoBackgroundColorStart" type="text" class="block w-full" placeholder="#ffffff" x-bind:disabled="appearanceImageAsBackground" />
                                </div>
                                <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoBackgroundColorStart')" />
                            </div>
                            <div>
                                <x-input-label for="public_menu_promo_background_color_end" :value="__('Color final')" />
                                <div class="mt-1 flex items-center gap-3">
                                    <input id="public_menu_promo_background_color_end" type="color" x-model="appearanceBackgroundColorEnd" x-on:input="syncAppearancePresetSelection()" wire:model="publicMenuPromoBackgroundColorEnd" x-bind:disabled="appearanceImageAsBackground" class="h-11 w-14 cursor-pointer rounded-2xl border border-[color:var(--app-stroke)] bg-white p-1 disabled:cursor-not-allowed disabled:opacity-50">
                                    <x-text-input x-model="appearanceBackgroundColorEnd" x-on:input="syncAppearancePresetSelection()" wire:model="publicMenuPromoBackgroundColorEnd" type="text" class="block w-full" placeholder="#dcedfb" x-bind:disabled="appearanceImageAsBackground" />
                                </div>
                                <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoBackgroundColorEnd')" />
                            </div>
                        </div>

                        <div x-cloak x-show="appearanceImageAsBackground" class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                            El degradado de fondo queda en pausa mientras la promoción use una imagen como fondo. Si desactivas esa opción, estos colores volverán a aplicarse.
                        </div>
                    </div>

                    <label class="inline-flex items-start gap-3 text-sm text-[color:var(--app-ink)]">
                        <input type="checkbox" x-model="appearanceImageAsBackground" wire:model="publicMenuPromoImageAsBackground" class="mt-0.5 rounded border-[color:var(--app-stroke)] text-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.18)]">
                        <span>
                            <span class="font-medium">Usar imagen como fondo de la promoción</span>
                            <span class="mt-1 block text-xs text-[color:var(--app-muted)]">La imagen cargada pasará al fondo del bloque y el contenido quedará superpuesto con más contraste. Funciona en principal, dividida y franja.</span>
                        </span>
                    </label>
                    <x-input-error class="mt-2" :messages="$errors->get('publicMenuPromoImageAsBackground')" />
                @else
                    <div class="rounded-2xl border border-dashed border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/45 px-4 py-4 text-sm text-[color:var(--app-muted)]">
                        En promociones de solo imagen no hay fondo editable porque la pieza gráfica ocupa todo el espacio visible.
                    </div>
                @endunless
            </div>

            <div class="app-form-actions">
                <x-primary-button wire:loading.attr="disabled" wire:target="save,promoImage">
                    <span wire:loading.remove wire:target="save,promoImage">{{ $selectedPromotionId ? __('Guardar cambios') : __('Crear promoción') }}</span>
                    <span wire:loading wire:target="save,promoImage">{{ __('Guardando...') }}</span>
                </x-primary-button>
            </div>
        </form>
        </section>

        <section class="system-panel h-fit p-6 sm:p-8 xl:sticky xl:top-6">
            <div class="mb-5 flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-brand)]">Vista previa</p>
                    <h3 class="mt-1 text-2xl font-semibold text-[color:var(--app-ink)]">Simulación de carta pública</h3>
                    <p class="mt-2 text-sm text-[color:var(--app-muted)]">Permanece visible mientras editas para comparar cambios sin volver a subir.</p>
                    <p class="mt-2 text-xs font-medium text-amber-700">Nota: en esta vista previa el texto se amplifica solo para edición. El tamaño publicado mantiene la escala real del menú.</p>
                </div>
                <a href="{{ route('public.menu', ['restaurant' => $restaurant->slug]) }}" target="_blank" rel="noopener noreferrer" class="app-muted-btn gap-2 text-sm">
                    <iconify-icon icon="mdi:open-in-new" class="text-lg"></iconify-icon>
                    Abrir
                </a>
            </div>

            <div x-cloak x-show="previewHasContent()" x-data="{
                    scale: 0.58,
                    maxScale: 0.58,
                    height: 0,
                    baseWidth: 820,
                    scaledWidth() {
                        return this.baseWidth * this.scale;
                    },
                    recalc() {
                        this.$nextTick(() => {
                            const stageWidth = this.$refs.previewStage?.clientWidth || 0;
                            const nextScale = stageWidth > 0
                                ? Math.min(this.maxScale, stageWidth / this.baseWidth)
                                : this.maxScale;

                            this.scale = nextScale > 0 ? nextScale : this.maxScale;
                            this.height = (this.$refs.previewCanvas?.offsetHeight || 0) * this.scale;
                        });
                    }
                }" x-init="recalc()" x-effect="generalBadge; generalTitle; generalBody; generalStartsAt; generalEndsAt; generalDisplayMode; generalCtaLabel; generalCtaUrl; generalOpportunityPrimaryIcon; generalOpportunityPrimaryLabel; generalOpportunityPrimaryValue; generalOpportunityPrimaryIconShape; generalOpportunityPrimaryGalleryPath; generalRemoveOpportunityPrimaryCustomIcon; generalOpportunitySecondaryIcon; generalOpportunitySecondaryLabel; generalOpportunitySecondaryValue; generalOpportunitySecondaryIconShape; generalOpportunitySecondaryGalleryPath; generalRemoveOpportunitySecondaryCustomIcon; generalImageOnly; generalImageFrame; generalRemovePromoImage; generalIsActive; appearanceTheme; appearanceVariant; appearanceCtaStyle; appearanceContentAlignment; appearanceImageFit; appearanceDecorationStyle; appearanceBackgroundColorStart; appearanceBackgroundColorEnd; appearanceImageAsBackground; filePreviewUrl; filePreviewOpportunityPrimaryIconUrl; filePreviewOpportunitySecondaryIconUrl; recalc()" x-on:resize.window.debounce.120ms="recalc()">
                <div x-ref="previewStage" class="overflow-hidden rounded-[28px]" :style="`height:${height}px`">
                    <div class="mx-auto" :style="`width:${scaledWidth()}px; height:${height}px`">
                        <div x-ref="previewCanvas" class="origin-top-left" :style="`width:${baseWidth}px; transform: scale(${scale});`">
                            <div x-cloak x-show="generalDisplayMode === 'popup'" class="rounded-[28px] bg-[rgba(15,23,42,0.55)] p-4">
                                <div class="overflow-hidden rounded-[30px] border border-white/16 shadow-[0_30px_60px_rgba(15,23,42,0.18)]" :class="previewDecorationClass()" :style="previewPanelStyle()">
                                    <div class="relative" :class="previewCardExtraClass()">
                                        <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_left,rgba(255,255,255,0.28),transparent_45%),radial-gradient(circle_at_bottom_right,rgba(255,255,255,0.14),transparent_42%)]"></div>
                                        <div x-cloak x-show="previewShowPattern()" class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 1px 1px, rgba(255,255,255,0.45) 1px, transparent 0); background-size: 18px 18px;"></div>
                                        <div class="relative z-[1] flex flex-col gap-5" :class="previewTextAlignClass()" :style="`color:${previewThemeConfig().text}`">
                                            <div class="flex flex-wrap items-center gap-3 text-xs font-semibold uppercase tracking-[0.16em]" :class="appearanceContentAlignment === 'center' ? 'justify-center' : (appearanceContentAlignment === 'right' ? 'justify-end' : 'justify-start')">
                                                <span class="rounded-full px-3 py-1" :style="`background:${previewThemeConfig().badgeBg}; color:${previewThemeConfig().badgeText};`" x-show="generalBadge || generalTitle || generalBody" x-text="generalBadge || 'Promoción activa'"></span>
                                                <span class="rounded-full bg-white/18 px-3 py-1" x-text="previewDisplayModeLabel()"></span>
                                                <span class="rounded-full bg-white/14 px-3 py-1" x-show="previewScheduleLabel()" x-text="previewScheduleLabel()"></span>
                                            </div>

                                            <div x-cloak x-show="generalImageOnly && currentPreviewImageUrl()" class="h-[320px] rounded-[26px] border border-white/18 bg-black/10 bg-cover bg-center" :style="`background-image: url('${currentPreviewImageUrl()}')`"></div>

                                            <template x-if="!generalImageOnly">
                                                <div class="grid gap-6" :class="previewVariantGridClass()">
                                                    <div class="flex flex-col gap-4" :class="previewTextAlignClass()">
                                                        <div>
                                                            <h4 class="text-[2.1rem] font-semibold leading-[1.04]" x-text="previewFallbackTitle()"></h4>
                                                            <p class="mt-3 text-[1.05rem] leading-8" :style="`color:${previewThemeConfig().muted}`" x-text="previewFallbackBody()"></p>
                                                        </div>

                                                        <div class="grid gap-3 sm:grid-cols-3">
                                                            <template x-for="item in previewOpportunityItems()" :key="item.label">
                                                                <div class="flex min-w-[140px] items-start gap-3">
                                                                    <span class="inline-flex shrink-0 items-center justify-center">
                                                                        <template x-if="item.iconUrl">
                                                                            <img :src="item.iconUrl" alt="" class="h-9 w-9 object-contain sm:h-10 sm:w-10" :class="item.iconShapeClass">
                                                                        </template>
                                                                        <template x-if="!item.iconUrl">
                                                                            <span class="inline-flex items-center justify-center text-[1.9rem] font-black leading-none sm:text-[2.1rem]" :class="item.color" x-text="item.glyph"></span>
                                                                        </template>
                                                                    </span>
                                                                    <div class="min-w-0">
                                                                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em]" :style="`color:${previewThemeConfig().muted}`" x-text="item.label"></p>
                                                                        <p class="mt-1 text-sm font-semibold" x-text="item.value"></p>
                                                                    </div>
                                                                </div>
                                                            </template>
                                                        </div>

                                                        <template x-if="previewCompositionLeadItem()">
                                                            <div class="mt-2 rounded-[24px] border border-white/30 bg-white/14 px-4 py-4 shadow-[0_16px_32px_rgba(15,23,42,0.12)]">
                                                                <div class="flex items-start gap-3">
                                                                    <span class="inline-flex shrink-0 items-center justify-center text-[2rem] font-black leading-none sm:text-[2.2rem]" :class="previewCompositionLeadItem().color" x-text="previewCompositionLeadItem().glyph"></span>
                                                                    <div class="min-w-0">
                                                                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em]" :style="`color:${previewThemeConfig().muted}`" x-text="previewCompositionLeadItem().label"></p>
                                                                        <p class="mt-1 text-base font-semibold sm:text-lg" x-text="previewCompositionLeadItem().value"></p>
                                                                        <p class="mt-1 text-sm" :style="`color:${previewThemeConfig().muted}`" x-show="previewCompositionLeadItem().description" x-text="previewCompositionLeadItem().description"></p>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </template>

                                                        <div x-cloak x-show="previewCompositionSupportItems().length > 0" class="mt-2 grid gap-3 sm:grid-cols-2">
                                                            <template x-for="item in previewCompositionSupportItems()" :key="`${item.label}-${item.value}`">
                                                                <div class="rounded-[22px] border border-white/30 bg-white/14 px-4 py-3 shadow-sm">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="inline-flex shrink-0 items-center justify-center text-[1.8rem] font-black leading-none sm:text-[2rem]" :class="item.color" x-text="item.glyph"></span>
                                                                        <div class="min-w-0">
                                                                            <p class="text-[10px] font-semibold uppercase tracking-[0.16em]" :style="`color:${previewThemeConfig().muted}`" x-text="item.label"></p>
                                                                            <p class="mt-1 text-sm font-semibold" x-text="item.value"></p>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </template>
                                                        </div>

                                                        <div class="flex flex-wrap items-center gap-3" :class="previewCtaJustifyClass()" x-show="generalCtaLabel || previewScheduleLabel()">
                                                            <a href="#" @click.prevent class="inline-flex rounded-2xl px-5 py-3 text-sm font-semibold" :class="previewCtaClass()" x-show="generalCtaLabel" x-text="generalCtaLabel || 'Reservar ahora'"></a>
                                                            <span class="text-sm font-medium" :style="`color:${previewThemeConfig().muted}`" x-show="!generalCtaLabel && previewScheduleLabel()" x-text="previewScheduleLabel()"></span>
                                                        </div>
                                                    </div>

                                                    <div x-cloak x-show="previewShowsVisualColumn()" class="w-full">
                                                        <template x-if="currentPreviewImageUrl()">
                                                            <div class="overflow-hidden rounded-[26px] border border-white/24 bg-white/12" :class="generalImageFrame === 'square' ? 'aspect-square' : 'aspect-[4/3]'">
                                                                <img :src="currentPreviewImageUrl()" alt="Preview promoción" class="h-full w-full" :class="appearanceImageFit === 'contain' ? 'object-contain p-4' : 'object-cover'">
                                                            </div>
                                                        </template>
                                                        <template x-if="!currentPreviewImageUrl()">
                                                            <div class="flex items-center justify-center rounded-[26px] border border-white/24 bg-white/12 p-6" :class="previewImageFrameClass()">
                                                                <div class="text-center">
                                                                    <div class="mx-auto flex items-center justify-center gap-3">
                                                                        <template x-for="icon in previewPlaceholderIcons()" :key="icon.glyph">
                                                                            <span class="inline-flex items-center justify-center text-[2.4rem] font-black leading-none sm:text-[2.8rem]" :class="icon.color" x-text="icon.glyph"></span>
                                                                        </template>
                                                                    </div>
                                                                    <p class="mt-4 text-sm font-semibold">Oferta lista para impulsar ventas</p>
                                                                    <p class="mt-2 text-sm" :style="`color:${previewThemeConfig().muted}`">Usa este bloque para remarcar una oportunidad limitada, reforzar el ahorro percibido y mover combos, bebidas o extras con mejor conversión.</p>
                                                                </div>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div x-cloak x-show="generalDisplayMode !== 'popup'" class="overflow-hidden rounded-[30px] border border-white/16 shadow-[0_30px_60px_rgba(15,23,42,0.18)]" :class="previewDecorationClass()" :style="previewPanelStyle()">
                                <div class="relative" :class="previewCardExtraClass()">
                                    <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_left,rgba(255,255,255,0.28),transparent_45%),radial-gradient(circle_at_bottom_right,rgba(255,255,255,0.14),transparent_42%)]"></div>
                                    <div x-cloak x-show="previewShowPattern()" class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 1px 1px, rgba(255,255,255,0.45) 1px, transparent 0); background-size: 18px 18px;"></div>
                                    <div class="relative z-[1] flex flex-col gap-5" :class="previewTextAlignClass()" :style="`color:${previewThemeConfig().text}`">
                                        <div class="flex flex-wrap items-center gap-3 text-xs font-semibold uppercase tracking-[0.16em]" :class="appearanceContentAlignment === 'center' ? 'justify-center' : (appearanceContentAlignment === 'right' ? 'justify-end' : 'justify-start')">
                                            <span class="rounded-full px-3 py-1" :style="`background:${previewThemeConfig().badgeBg}; color:${previewThemeConfig().badgeText};`" x-show="generalBadge || generalTitle || generalBody" x-text="generalBadge || 'Promoción activa'"></span>
                                            <span class="rounded-full bg-white/18 px-3 py-1" x-text="previewDisplayModeLabel()"></span>
                                            <span class="rounded-full bg-white/14 px-3 py-1" x-show="previewScheduleLabel()" x-text="previewScheduleLabel()"></span>
                                        </div>

                                        <div x-cloak x-show="generalImageOnly && currentPreviewImageUrl()" class="h-[320px] rounded-[26px] border border-white/18 bg-black/10 bg-cover bg-center" :style="`background-image: url('${currentPreviewImageUrl()}')`"></div>

                                        <template x-if="!generalImageOnly">
                                            <div class="grid gap-6" :class="previewVariantGridClass()">
                                                <div class="flex flex-col gap-4" :class="previewTextAlignClass()">
                                                    <div>
                                                        <h4 class="text-[2.1rem] font-semibold leading-[1.04]" x-text="previewFallbackTitle()"></h4>
                                                        <p class="mt-3 text-[1.05rem] leading-8" :style="`color:${previewThemeConfig().muted}`" x-text="previewFallbackBody()"></p>
                                                    </div>

                                                    <div class="grid gap-3 sm:grid-cols-3">
                                                        <template x-for="item in previewOpportunityItems()" :key="item.label">
                                                            <div class="flex min-w-[140px] items-start gap-3">
                                                                <span class="inline-flex shrink-0 items-center justify-center">
                                                                    <template x-if="item.iconUrl">
                                                                        <img :src="item.iconUrl" alt="" class="h-9 w-9 object-contain sm:h-10 sm:w-10" :class="item.iconShapeClass">
                                                                    </template>
                                                                    <template x-if="!item.iconUrl">
                                                                        <span class="inline-flex items-center justify-center text-[1.9rem] font-black leading-none sm:text-[2.1rem]" :class="item.color" x-text="item.glyph"></span>
                                                                    </template>
                                                                </span>
                                                                <div class="min-w-0">
                                                                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em]" :style="`color:${previewThemeConfig().muted}`" x-text="item.label"></p>
                                                                    <p class="mt-1 text-sm font-semibold" x-text="item.value"></p>
                                                                </div>
                                                            </div>
                                                        </template>
                                                    </div>

                                                    <template x-if="previewCompositionLeadItem()">
                                                        <div class="mt-2 rounded-[24px] border border-white/30 bg-white/14 px-4 py-4 shadow-[0_16px_32px_rgba(15,23,42,0.12)]">
                                                            <div class="flex items-start gap-3">
                                                                <span class="inline-flex shrink-0 items-center justify-center text-[2rem] font-black leading-none sm:text-[2.2rem]" :class="previewCompositionLeadItem().color" x-text="previewCompositionLeadItem().glyph"></span>
                                                                <div class="min-w-0">
                                                                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em]" :style="`color:${previewThemeConfig().muted}`" x-text="previewCompositionLeadItem().label"></p>
                                                                    <p class="mt-1 text-base font-semibold sm:text-lg" x-text="previewCompositionLeadItem().value"></p>
                                                                    <p class="mt-1 text-sm" :style="`color:${previewThemeConfig().muted}`" x-show="previewCompositionLeadItem().description" x-text="previewCompositionLeadItem().description"></p>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </template>

                                                    <div x-cloak x-show="previewCompositionSupportItems().length > 0" class="mt-2 grid gap-3 sm:grid-cols-2">
                                                        <template x-for="item in previewCompositionSupportItems()" :key="`${item.label}-${item.value}`">
                                                            <div class="rounded-[22px] border border-white/30 bg-white/14 px-4 py-3 shadow-sm">
                                                                <div class="flex items-start gap-3">
                                                                    <span class="inline-flex shrink-0 items-center justify-center text-[1.8rem] font-black leading-none sm:text-[2rem]" :class="item.color" x-text="item.glyph"></span>
                                                                    <div class="min-w-0">
                                                                        <p class="text-[10px] font-semibold uppercase tracking-[0.16em]" :style="`color:${previewThemeConfig().muted}`" x-text="item.label"></p>
                                                                        <p class="mt-1 text-sm font-semibold" x-text="item.value"></p>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </template>
                                                    </div>

                                                    <div class="flex flex-wrap items-center gap-3" :class="previewCtaJustifyClass()" x-show="generalCtaLabel || previewScheduleLabel()">
                                                        <a href="#" @click.prevent class="inline-flex rounded-2xl px-5 py-3 text-sm font-semibold" :class="previewCtaClass()" x-show="generalCtaLabel" x-text="generalCtaLabel || 'Reservar ahora'"></a>
                                                        <span class="text-sm font-medium" :style="`color:${previewThemeConfig().muted}`" x-show="!generalCtaLabel && previewScheduleLabel()" x-text="previewScheduleLabel()"></span>
                                                    </div>
                                                </div>

                                                <div x-cloak x-show="previewShowsVisualColumn()" class="w-full">
                                                    <template x-if="currentPreviewImageUrl()">
                                                        <div class="overflow-hidden rounded-[26px] border border-white/24 bg-white/12" :class="generalImageFrame === 'square' ? 'aspect-square' : 'aspect-[4/3]'">
                                                            <img :src="currentPreviewImageUrl()" alt="Preview promoción" class="h-full w-full" :class="appearanceImageFit === 'contain' ? 'object-contain p-4' : 'object-cover'">
                                                        </div>
                                                    </template>
                                                    <template x-if="!currentPreviewImageUrl()">
                                                        <div class="flex items-center justify-center rounded-[26px] border border-white/24 bg-white/12 p-6" :class="previewImageFrameClass()">
                                                            <div class="text-center">
                                                                <div class="mx-auto flex items-center justify-center gap-3">
                                                                    <template x-for="icon in previewPlaceholderIcons()" :key="icon.glyph">
                                                                        <span class="inline-flex items-center justify-center text-[2.4rem] font-black leading-none sm:text-[2.8rem]" :class="icon.color" x-text="icon.glyph"></span>
                                                                    </template>
                                                                </div>
                                                                <p class="mt-4 text-sm font-semibold">Oferta lista para impulsar ventas</p>
                                                                <p class="mt-2 text-sm" :style="`color:${previewThemeConfig().muted}`">Usa este bloque para remarcar una oportunidad limitada, reforzar el ahorro percibido y mover combos, bebidas o extras con mejor conversión.</p>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div x-cloak x-show="!previewHasContent()" class="rounded-[28px] border border-dashed border-[color:var(--app-stroke)] bg-white/78 p-8 text-center">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-[22px] bg-[color:var(--app-brand-soft)] text-[color:var(--app-brand)]">
                        <iconify-icon icon="mdi:brightness-percent" class="text-[2rem]"></iconify-icon>
                    </div>
                    <p class="mt-4 text-lg font-semibold text-[color:var(--app-ink)]">Aún no hay una promoción configurada</p>
                    <p class="mt-2 text-sm text-[color:var(--app-muted)]">Completa al menos el título o la descripción para activar la vista previa de este módulo.</p>
            </div>
        </section>
    </div>
</div>