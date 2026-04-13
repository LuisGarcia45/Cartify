@props([
    'promotion',
    'imageUrl' => null,
    'preview' => false,
    'showModeBadge' => false,
])

@php
    $variant = data_get($promotion, 'layout_variant', 'spotlight');
    $theme = data_get($promotion, 'theme', 'emerald');
    $themeStyles = [
        'emerald' => [
            'panel' => 'border-[rgba(15,118,110,0.18)] bg-[linear-gradient(135deg,rgba(255,255,255,0.98),rgba(220,252,231,0.76),rgba(219,234,254,0.78))]',
            'badge' => 'bg-[rgba(15,118,110,0.12)] text-teal-800',
            'text' => 'text-stone-900',
            'body' => 'text-stone-700',
            'muted' => 'text-teal-900/80',
            'button' => 'bg-[linear-gradient(135deg,#0f766e,#1d4ed8)] text-white shadow-[0_16px_30px_rgba(15,118,110,0.2)]',
            'icon' => 'mdi:brightness-percent',
            'iconColor' => 'text-teal-700',
            'topOrb' => 'bg-teal-300/45',
            'bottomOrb' => 'bg-sky-300/32',
            'surfaceWash' => 'bg-[radial-gradient(circle_at_top_left,rgba(255,255,255,0.82),transparent_48%),radial-gradient(circle_at_bottom_right,rgba(59,130,246,0.12),transparent_42%)]',
            'imageShell' => 'border-white/50 bg-white/30',
            'imageHalo' => 'from-teal-400/24 via-sky-200/18 to-white/10',
            'titleGradient' => 'from-teal-900 via-sky-700 to-emerald-600',
        ],
        'sunset' => [
            'panel' => 'border-[rgba(234,88,12,0.16)] bg-[linear-gradient(135deg,rgba(255,247,237,0.98),rgba(254,215,170,0.72),rgba(254,240,138,0.68))]',
            'badge' => 'bg-[rgba(234,88,12,0.12)] text-orange-800',
            'text' => 'text-stone-900',
            'body' => 'text-stone-700',
            'muted' => 'text-orange-950/78',
            'button' => 'bg-[linear-gradient(135deg,#ea580c,#b45309)] text-white shadow-[0_16px_30px_rgba(234,88,12,0.2)]',
            'icon' => 'mdi:fire-circle',
            'iconColor' => 'text-orange-700',
            'topOrb' => 'bg-amber-300/46',
            'bottomOrb' => 'bg-orange-300/34',
            'surfaceWash' => 'bg-[radial-gradient(circle_at_top_left,rgba(255,255,255,0.72),transparent_46%),radial-gradient(circle_at_bottom_right,rgba(249,115,22,0.14),transparent_42%)]',
            'imageShell' => 'border-white/52 bg-white/32',
            'imageHalo' => 'from-amber-300/28 via-orange-200/18 to-white/8',
            'titleGradient' => 'from-orange-800 via-rose-600 to-amber-500',
        ],
        'berry' => [
            'panel' => 'border-[rgba(190,24,93,0.16)] bg-[linear-gradient(135deg,rgba(255,241,242,0.98),rgba(251,207,232,0.72),rgba(224,231,255,0.72))]',
            'badge' => 'bg-[rgba(190,24,93,0.12)] text-pink-800',
            'text' => 'text-stone-900',
            'body' => 'text-stone-700',
            'muted' => 'text-pink-950/78',
            'button' => 'bg-[linear-gradient(135deg,#be185d,#7c3aed)] text-white shadow-[0_16px_30px_rgba(190,24,93,0.2)]',
            'icon' => 'mdi:star-four-points-circle',
            'iconColor' => 'text-pink-700',
            'topOrb' => 'bg-pink-300/40',
            'bottomOrb' => 'bg-violet-300/30',
            'surfaceWash' => 'bg-[radial-gradient(circle_at_top_left,rgba(255,255,255,0.76),transparent_46%),radial-gradient(circle_at_bottom_right,rgba(168,85,247,0.14),transparent_42%)]',
            'imageShell' => 'border-white/50 bg-white/28',
            'imageHalo' => 'from-pink-300/24 via-violet-300/16 to-white/10',
            'titleGradient' => 'from-fuchsia-800 via-violet-700 to-pink-500',
        ],
        'midnight' => [
            'panel' => 'border-[rgba(30,41,59,0.18)] bg-[linear-gradient(135deg,rgba(15,23,42,0.98),rgba(30,41,59,0.94),rgba(15,118,110,0.72))]',
            'badge' => 'bg-white/12 text-white',
            'text' => 'text-white',
            'body' => 'text-white',
            'muted' => 'text-white',
            'button' => 'border border-white/18 bg-white/10 text-white shadow-[0_16px_30px_rgba(15,23,42,0.24)]',
            'icon' => 'mdi:lightning-bolt-circle',
            'iconColor' => 'text-white',
            'topOrb' => 'bg-cyan-400/22',
            'bottomOrb' => 'bg-emerald-300/18',
            'surfaceWash' => 'bg-[radial-gradient(circle_at_top_left,rgba(255,255,255,0.12),transparent_44%),radial-gradient(circle_at_bottom_right,rgba(45,212,191,0.12),transparent_42%)]',
            'imageShell' => 'border-white/24 bg-white/12',
            'imageHalo' => 'from-cyan-300/18 via-emerald-300/14 to-white/6',
            'titleGradient' => 'from-cyan-200 via-fuchsia-200 to-amber-200',
        ],
    ];
    $styles = $themeStyles[$theme] ?? $themeStyles['emerald'];
    $usesDarkTheme = $theme === 'midnight';
    $resolvedImageUrl = $imageUrl ?: (data_get($promotion, 'image_path') ? asset('storage/'.data_get($promotion, 'image_path')) : null);
    $badge = data_get($promotion, 'badge');
    $title = data_get($promotion, 'title');
    $body = data_get($promotion, 'body');
    $ctaLabel = data_get($promotion, 'cta_label');
    $ctaUrl = data_get($promotion, 'cta_url');
    $scheduleLabel = data_get($promotion, 'schedule_label');
    $opportunityPrimaryIconKey = data_get($promotion, 'opportunity_primary_icon', 'percent');
    $opportunityPrimaryLabel = data_get($promotion, 'opportunity_primary_label') ?: 'Oferta';
    $opportunityPrimaryValue = data_get($promotion, 'opportunity_primary_value') ?: ($badge ?: 'Beneficio visible para activar la compra');
    $opportunitySecondaryIconKey = data_get($promotion, 'opportunity_secondary_icon', 'clock');
    $opportunitySecondaryLabel = data_get($promotion, 'opportunity_secondary_label') ?: 'Oportunidad';
    $opportunitySecondaryValue = data_get($promotion, 'opportunity_secondary_value') ?: ($scheduleLabel ?: 'Momento ideal para aprovechar esta promo');
    $opportunityPrimaryCustomIconPath = data_get($promotion, 'opportunity_primary_custom_icon_path');
    $opportunitySecondaryCustomIconPath = data_get($promotion, 'opportunity_secondary_custom_icon_path');
    $opportunityPrimaryCustomIconShape = data_get($promotion, 'opportunity_primary_custom_icon_shape', 'rounded');
    $opportunitySecondaryCustomIconShape = data_get($promotion, 'opportunity_secondary_custom_icon_shape', 'rounded');
    $opportunityPrimaryCustomIconUrl = $opportunityPrimaryCustomIconPath ? asset('storage/'.$opportunityPrimaryCustomIconPath) : null;
    $opportunitySecondaryCustomIconUrl = $opportunitySecondaryCustomIconPath ? asset('storage/'.$opportunitySecondaryCustomIconPath) : null;
    $opportunityIconOptions = \App\Models\PublicMenuPromotion::opportunityIconOptions();
    $opportunityPrimaryIcon = $opportunityIconOptions[$opportunityPrimaryIconKey] ?? $opportunityIconOptions['percent'];
    $opportunitySecondaryIcon = $opportunityIconOptions[$opportunitySecondaryIconKey] ?? $opportunityIconOptions['clock'];
    $displayMode = data_get($promotion, 'display_mode', 'inline');
    $imageAsBackground = (bool) data_get($promotion, 'image_as_background', false);
    $imageFrame = data_get($promotion, 'image_frame', 'landscape');
    $imageOnly = (bool) data_get($promotion, 'image_only', false);
    $ctaStyle = data_get($promotion, 'cta_style', 'solid');
    $contentAlignment = data_get($promotion, 'content_alignment', 'left');
    $compositionStyle = data_get($promotion, 'composition_style', 'editorial');
    $imageFit = data_get($promotion, 'image_fit', 'cover');
    $decorationStyle = data_get($promotion, 'decoration_style', 'none');
    $displayModeLabel = data_get($promotion, 'display_mode_label', \App\Models\PublicMenuPromotion::displayModeLabel($displayMode));
    $resolvedBackgroundColorStart = data_get($promotion, 'resolved_background_color_start', data_get($promotion, 'background_color_start'));
    $resolvedBackgroundColorEnd = data_get($promotion, 'resolved_background_color_end', data_get($promotion, 'background_color_end'));
    $usesBannerImageBackground = ! $imageOnly && $imageAsBackground && filled($resolvedImageUrl);
    $customPanelStyle = is_string($resolvedBackgroundColorStart)
        && is_string($resolvedBackgroundColorEnd)
        && preg_match('/^#[0-9A-Fa-f]{6}$/', $resolvedBackgroundColorStart)
        && preg_match('/^#[0-9A-Fa-f]{6}$/', $resolvedBackgroundColorEnd)
        && ! $usesBannerImageBackground
            ? "background-image: linear-gradient(135deg, {$resolvedBackgroundColorStart}, {$resolvedBackgroundColorEnd});"
            : null;
    $bannerStyle = $usesBannerImageBackground
        ? "background-image: linear-gradient(135deg, rgba(15, 23, 42, 0.78), rgba(15, 118, 110, 0.58)), url('{$resolvedImageUrl}'); background-size: cover; background-position: center;"
        : $customPanelStyle;
    $bannerPanelClasses = $usesBannerImageBackground ? 'border-transparent bg-slate-950/70' : $styles['panel'];
    $bannerBadgeClasses = $usesBannerImageBackground ? 'bg-white/14 text-white' : $styles['badge'];
    $bannerModeBadgeClasses = $usesBannerImageBackground
        ? 'bg-white/12 text-white'
        : ($usesDarkTheme ? 'text-white' : 'text-stone-700 bg-white/60');
    $bannerTextClass = $usesBannerImageBackground ? 'text-white' : $styles['text'];
    $bannerBodyClass = $usesBannerImageBackground ? 'text-white' : $styles['body'];
    $bannerMutedClass = $usesBannerImageBackground ? 'text-white' : $styles['muted'];
    $modeBadgeClasses = $usesDarkTheme ? 'text-white' : 'text-stone-700 bg-white/60';
    $contentPanelClasses = $usesBannerImageBackground ? $bannerPanelClasses : $styles['panel'];
    $contentBadgeClasses = $usesBannerImageBackground ? $bannerBadgeClasses : $styles['badge'];
    $contentModeBadgeClasses = $usesBannerImageBackground ? $bannerModeBadgeClasses : $modeBadgeClasses;
    $contentTextClass = $usesBannerImageBackground ? $bannerTextClass : $styles['text'];
    $contentBodyClass = $usesBannerImageBackground ? $bannerBodyClass : $styles['body'];
    $contentMutedClass = $usesBannerImageBackground ? $bannerMutedClass : $styles['muted'];
    $ctaClassesByTheme = [
        'emerald' => [
            'solid' => 'bg-[linear-gradient(135deg,#0f766e,#1d4ed8)] text-white shadow-[0_16px_30px_rgba(15,118,110,0.2)]',
            'soft' => 'bg-teal-900/8 text-teal-950 ring-1 ring-teal-800/10',
            'outline' => 'border border-teal-700/20 bg-white/45 text-teal-900',
            'ghost' => 'bg-white/20 text-teal-950',
        ],
        'sunset' => [
            'solid' => 'bg-[linear-gradient(135deg,#ea580c,#b45309)] text-white shadow-[0_16px_30px_rgba(234,88,12,0.2)]',
            'soft' => 'bg-orange-900/8 text-orange-950 ring-1 ring-orange-800/10',
            'outline' => 'border border-orange-700/20 bg-white/45 text-orange-950',
            'ghost' => 'bg-white/20 text-orange-950',
        ],
        'berry' => [
            'solid' => 'bg-[linear-gradient(135deg,#be185d,#7c3aed)] text-white shadow-[0_16px_30px_rgba(190,24,93,0.2)]',
            'soft' => 'bg-pink-900/8 text-pink-950 ring-1 ring-pink-800/10',
            'outline' => 'border border-pink-700/20 bg-white/45 text-pink-950',
            'ghost' => 'bg-white/20 text-pink-950',
        ],
        'midnight' => [
            'solid' => 'border border-white/18 bg-white/10 text-white shadow-[0_16px_30px_rgba(15,23,42,0.24)]',
            'soft' => 'bg-white/12 text-white ring-1 ring-white/12',
            'outline' => 'border border-white/28 bg-transparent text-white',
            'ghost' => 'bg-white/10 text-white',
        ],
    ];
    $ctaClasses = $ctaClassesByTheme[$theme][$ctaStyle] ?? $styles['button'];
    $topOrbClasses = $styles['topOrb'] ?? 'bg-white/24';
    $bottomOrbClasses = $styles['bottomOrb'] ?? 'bg-white/18';
    $surfaceWashClasses = $styles['surfaceWash'] ?? 'bg-[radial-gradient(circle_at_top_left,rgba(255,255,255,0.4),transparent_44%)]';
    $imageShellClasses = $styles['imageShell'] ?? 'border-white/40 bg-white/22';
    $imageHaloClasses = $styles['imageHalo'] ?? 'from-white/18 via-white/10 to-transparent';
    $titleGradientClasses = $styles['titleGradient'] ?? 'from-slate-900 via-sky-700 to-emerald-600';
    $alignmentTextClass = match ($contentAlignment) {
        'center' => 'text-center',
        'right' => 'text-right',
        default => 'text-left',
    };
    $alignmentItemClass = match ($contentAlignment) {
        'center' => 'items-center',
        'right' => 'items-end',
        default => 'items-start',
    };
    $alignmentCtaClass = match ($contentAlignment) {
        'center' => 'justify-center',
        'right' => 'justify-end',
        'apart' => 'justify-between',
        default => 'justify-start',
    };
    $bannerLayoutClasses = match ($contentAlignment) {
        'center' => 'items-center text-center',
        'right' => 'items-end text-right lg:flex-row lg:items-center lg:justify-between',
        'apart' => 'lg:flex-row lg:items-start lg:justify-between',
        default => 'lg:flex-row lg:items-center lg:justify-between',
    };
    $textContainerClasses = trim($alignmentTextClass.' '.match ($contentAlignment) {
        'center' => 'mx-auto',
        'right' => 'ml-auto',
        default => '',
    });
    $backgroundContentClusterClasses = $usesBannerImageBackground
        ? 'w-full max-w-[480px] rounded-[30px] bg-[rgba(15,23,42,0.42)] p-5 shadow-[0_24px_50px_rgba(15,23,42,0.24)] backdrop-blur-[6px] sm:p-6'
        : '';
    $imageFrameWrapperClasses = $contentAlignment === 'center'
        ? 'w-full justify-self-center lg:justify-self-center'
        : 'w-full justify-self-start lg:justify-self-end';
    $imageObjectClass = $imageFit === 'contain' ? 'object-contain p-3' : 'object-cover';
    $sectionDecorationClasses = match ($decorationStyle) {
        'glow' => 'ring-1 ring-white/18 shadow-[0_24px_52px_rgba(15,23,42,0.16)]',
        'glass' => 'border border-white/35 bg-white/10 backdrop-blur-[10px] shadow-[0_20px_45px_rgba(15,23,42,0.12)]',
        'outline' => 'border-2 ring-1 ring-white/26',
        default => '',
    };
    $showPatternOverlay = $decorationStyle === 'pattern';
    $bannerContentRowClasses = trim(($contentAlignment === 'apart' ? 'lg:flex-row lg:items-center lg:justify-between' : '').' '.($contentAlignment === 'center' ? 'items-center' : ''));
    $showsVisualColumn = ! $usesBannerImageBackground && (filled($resolvedImageUrl) || $preview);
    $splitShellClasses = $showsVisualColumn
        ? 'relative z-[1] grid gap-6 lg:grid-cols-[minmax(0,1.15fr)_280px] lg:items-center'
        : 'relative z-[1] grid gap-6';
    $spotlightShellClasses = $showsVisualColumn
        ? 'relative z-[1] grid gap-7 lg:grid-cols-[minmax(0,1fr)_300px] lg:items-center'
        : 'relative z-[1] grid gap-6';
    $imageFrameClasses = match (true) {
        $imageFrame === 'square' && $variant === 'split' => 'aspect-square max-w-[240px]',
        $imageFrame === 'square' => 'aspect-square max-w-[280px]',
        $variant === 'split' && $displayMode === 'popup' => 'aspect-[4/3] max-w-[280px]',
        $variant === 'split' => 'aspect-[4/3] max-w-[260px]',
        $displayMode === 'strip' => 'aspect-[16/9] max-w-[320px]',
        $displayMode === 'popup' => 'aspect-[4/3] max-w-[320px]',
        default => 'aspect-[4/3] max-w-[280px]',
    };
    $bannerTitleClasses = $preview ? 'text-[2.05rem] sm:text-[2.25rem]' : 'text-[2rem] leading-[1.05] sm:text-[2.3rem]';
    $contentTitleClasses = $preview ? 'text-[2.15rem] sm:text-[2.35rem]' : 'text-[2.1rem] leading-[1.04] sm:text-[2.55rem]';
    $bodyTextClasses = $preview ? 'text-[1.08rem] leading-8 sm:text-[1.12rem]' : 'text-[1rem] leading-8 sm:text-[1.05rem]';
    $textBodyWidthClasses = $usesBannerImageBackground
        ? 'max-w-none'
        : match ($contentAlignment) {
            'center' => 'mx-auto max-w-2xl',
            'right' => 'ml-auto max-w-2xl',
            default => 'max-w-2xl',
        };
    $compositionBadgeLabel = $badge ?: match ($compositionStyle) {
        'commercial' => 'Oferta activa',
        'modular' => 'Bloque destacado',
        default => 'Selección curada',
    };
    $compositionBodyShellClasses = $usesBannerImageBackground
        ? 'mt-3 border-l-2 border-white/30 pl-4 sm:pl-5'
        : match ($compositionStyle) {
            'commercial' => 'mt-4 rounded-[28px] border border-white/34 bg-white/42 p-4 shadow-[0_18px_34px_rgba(15,23,42,0.08)]',
            'modular' => 'mt-4 rounded-[28px] border border-white/34 bg-white/48 p-4 shadow-[0_18px_34px_rgba(15,23,42,0.08)]',
            default => 'mt-4 border-l-2 border-white/40 pl-4 sm:pl-5',
        };
    $compositionTitleAccentClasses = match ($compositionStyle) {
        'commercial', 'modular' => 'bg-gradient-to-r '.$titleGradientClasses.' bg-clip-text text-transparent',
        default => $usesDarkTheme ? 'bg-gradient-to-r '.$titleGradientClasses.' bg-clip-text text-transparent' : '',
    };
    $compositionLeadCardClasses = match ($compositionStyle) {
        'commercial' => $usesDarkTheme
            ? 'mt-5 rounded-[24px] border border-white/16 bg-white/10 px-4 py-4 shadow-[0_16px_32px_rgba(15,23,42,0.16)] backdrop-blur-sm'
            : 'mt-5 rounded-[24px] border border-white/36 bg-white/62 px-4 py-4 shadow-[0_16px_32px_rgba(15,23,42,0.1)]',
        'modular' => $usesDarkTheme
            ? 'mt-5 rounded-[24px] border border-white/16 bg-white/10 px-4 py-4 shadow-[0_16px_32px_rgba(15,23,42,0.16)] backdrop-blur-sm'
            : 'mt-5 rounded-[24px] border border-white/36 bg-white/62 px-4 py-4 shadow-[0_16px_32px_rgba(15,23,42,0.1)]',
        default => '',
    };
    $compositionSupportCardClasses = match ($compositionStyle) {
        'commercial' => $usesDarkTheme
            ? 'rounded-[22px] border border-white/14 bg-white/8 px-4 py-3 shadow-[0_12px_24px_rgba(15,23,42,0.16)] backdrop-blur-sm'
            : 'rounded-[22px] border border-white/40 bg-white/58 px-4 py-3 shadow-sm',
        'modular' => $usesDarkTheme
            ? 'rounded-[22px] border border-white/14 bg-white/8 px-4 py-3 shadow-[0_12px_24px_rgba(15,23,42,0.16)] backdrop-blur-sm'
            : 'rounded-[22px] border border-white/40 bg-white/70 px-4 py-3 shadow-sm',
        default => '',
    };
    $compositionLeadItem = match ($compositionStyle) {
        'commercial' => [
            'icon' => 'mdi:brightness-percent',
            'icon_classes' => 'text-yellow-400 drop-shadow-[0_8px_18px_rgba(250,204,21,0.38)]',
            'preview_glyph' => '%',
            'label' => 'Beneficio principal',
            'value' => $compositionBadgeLabel,
            'description' => $scheduleLabel ?: null,
        ],
        default => null,
    };
    $compositionSupportItems = match ($compositionStyle) {
        'modular' => [
            ...($scheduleLabel ? [[
                'icon' => 'mdi:clock-outline',
                'icon_classes' => 'text-red-500 drop-shadow-[0_8px_18px_rgba(239,68,68,0.34)]',
                'preview_glyph' => '!',
                'label' => 'Vigencia',
                'value' => $scheduleLabel,
            ]] : []),
            ...(($badge && ! $scheduleLabel) ? [[
                'icon' => 'mdi:star-four-points-circle-outline',
                'icon_classes' => 'text-yellow-400 drop-shadow-[0_8px_18px_rgba(250,204,21,0.38)]',
                'preview_glyph' => '*',
                'label' => 'Especial',
                'value' => $badge,
            ]] : []),
        ],
        default => [],
    };
    $compositionCtaZoneClasses = $usesBannerImageBackground
        ? 'mt-5'
        : match ($compositionStyle) {
            'commercial' => 'mt-6',
            'modular' => 'mt-6 pt-1',
            default => 'mt-6',
        };
    $hasCta = filled($ctaLabel);
    $opportunityCardsWrapperClasses = $usesBannerImageBackground
        ? 'mt-5 grid gap-3 sm:grid-cols-3'
        : 'mt-5 flex flex-wrap gap-x-5 gap-y-3';
    $placeholderIconCluster = [
        [
            'icon' => 'mdi:brightness-percent',
            'icon_classes' => 'text-yellow-400 drop-shadow-[0_8px_18px_rgba(250,204,21,0.38)]',
            'preview_glyph' => '%',
        ],
        [
            'icon' => 'mdi:star-four-points-circle-outline',
            'icon_classes' => 'text-red-500 drop-shadow-[0_8px_18px_rgba(239,68,68,0.32)]',
            'preview_glyph' => '*',
        ],
        [
            'icon' => 'mdi:alarm',
            'icon_classes' => 'text-blue-500 drop-shadow-[0_8px_18px_rgba(59,130,246,0.34)]',
            'preview_glyph' => '!',
        ],
    ];
    $resolveOpportunityIconClasses = static function (string $iconKey): string {
        return match ($iconKey) {
            'clock' => 'text-red-500 drop-shadow-[0_8px_18px_rgba(239,68,68,0.34)]',
            'tag' => 'text-cyan-500 drop-shadow-[0_8px_18px_rgba(6,182,212,0.34)]',
            'star' => 'text-fuchsia-500 drop-shadow-[0_8px_18px_rgba(217,70,239,0.34)]',
            'fire' => 'text-orange-500 drop-shadow-[0_8px_18px_rgba(249,115,22,0.34)]',
            'gift' => 'text-emerald-500 drop-shadow-[0_8px_18px_rgba(16,185,129,0.34)]',
            'sparkles' => 'text-violet-500 drop-shadow-[0_8px_18px_rgba(139,92,246,0.34)]',
            'ticket' => 'text-sky-500 drop-shadow-[0_8px_18px_rgba(14,165,233,0.34)]',
            'heart' => 'text-rose-500 drop-shadow-[0_8px_18px_rgba(244,63,94,0.34)]',
            'medal' => 'text-amber-500 drop-shadow-[0_8px_18px_rgba(245,158,11,0.34)]',
            'lightning' => 'text-indigo-500 drop-shadow-[0_8px_18px_rgba(99,102,241,0.34)]',
            default => 'text-yellow-400 drop-shadow-[0_8px_18px_rgba(250,204,21,0.38)]',
        };
    };
    $resolveOpportunityCustomIconShapeClass = static function (?string $shape): string {
        return match ($shape) {
            'circle' => 'rounded-full',
            'square' => 'rounded-none',
            default => 'rounded-2xl',
        };
    };
    $salesOpportunityItems = array_values(array_filter([
        [
            'icon' => $opportunityPrimaryIcon['icon'],
            'icon_classes' => $resolveOpportunityIconClasses($opportunityPrimaryIconKey),
            'preview_glyph' => $opportunityPrimaryIcon['preview_glyph'],
            'custom_icon_url' => $opportunityPrimaryCustomIconUrl,
            'custom_icon_shape_class' => $resolveOpportunityCustomIconShapeClass($opportunityPrimaryCustomIconShape),
            'label' => $opportunityPrimaryLabel,
            'value' => $opportunityPrimaryValue,
        ],
        [
            'icon' => $opportunitySecondaryIcon['icon'],
            'icon_classes' => $resolveOpportunityIconClasses($opportunitySecondaryIconKey),
            'preview_glyph' => $opportunitySecondaryIcon['preview_glyph'],
            'custom_icon_url' => $opportunitySecondaryCustomIconUrl,
            'custom_icon_shape_class' => $resolveOpportunityCustomIconShapeClass($opportunitySecondaryCustomIconShape),
            'label' => $opportunitySecondaryLabel,
            'value' => $opportunitySecondaryValue,
        ],
    ]));
    $fallbackTitle = 'Oferta recomendada para hoy';
    $fallbackBody = 'Aprovecha esta oportunidad del momento, destaca el valor de la promo y empuja una decision de compra mas rapida en la carta.';
    $fallbackEmptyTitle = 'Oferta lista para impulsar ventas';
    $fallbackEmptyBody = 'Usa este bloque para remarcar una oportunidad limitada, reforzar el ahorro percibido y mover combos, bebidas o extras con mejor conversion.';
@endphp

@if($imageOnly && $resolvedImageUrl)
    <section {{ $attributes->class(['overflow-hidden']) }} data-promotion-style="image-only" data-promotion-shape="{{ $imageFrame }}">
        <div class="mx-auto w-full {{ $imageFrame === 'square' ? 'max-w-[380px] lg:max-w-[420px]' : 'max-w-4xl' }}">
            <div class="overflow-hidden {{ $imageFrame === 'square' ? 'aspect-square rounded-[30px]' : 'aspect-[16/9] rounded-[30px] sm:aspect-[5/2]' }}">
                <img src="{{ $resolvedImageUrl }}" alt="Promoción visual" class="h-full w-full {{ $imageObjectClass }} object-center">
            </div>
        </div>
    </section>
@elseif($variant === 'banner')
    <section {{ $attributes->merge(['style' => $bannerStyle])->class(['relative isolate overflow-hidden rounded-[34px] border px-5 py-6 shadow-[0_24px_60px_rgba(15,23,42,0.12)] sm:px-7 sm:py-7', $bannerPanelClasses, $sectionDecorationClasses]) }}>
        <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-14 h-40 w-40 rounded-full blur-3xl {{ $topOrbClasses }}"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 left-0 h-40 w-40 rounded-full blur-3xl {{ $bottomOrbClasses }}"></div>
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-80 {{ $surfaceWashClasses }}"></div>
        @if($showPatternOverlay)
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 1px 1px, rgba(255,255,255,0.5) 1px, transparent 0); background-size: 18px 18px;"></div>
        @endif
        <div class="relative z-[1] flex flex-col gap-4 {{ $bannerLayoutClasses }}">
            <div class="min-w-0 {{ $textContainerClasses }}">
                <x-public-menu-promotion-meta :badge="$badge" :badge-classes="$bannerBadgeClasses" :show-mode-badge="$showModeBadge" :mode-label="$displayModeLabel" :mode-badge-classes="$bannerModeBadgeClasses" :schedule-label="$scheduleLabel" :muted-classes="$bannerMutedClass" :preview="$preview" />
                <div class="mt-4 flex flex-col gap-4 {{ $bannerContentRowClasses }}">
                    <div class="min-w-0 {{ $textContainerClasses }} {{ $backgroundContentClusterClasses }}">
                        <h3 class="font-['Fraunces'] font-semibold leading-tight {{ $bannerTitleClasses }} {{ $bannerTextClass }} {{ $compositionTitleAccentClasses }}">{{ $title ?: $fallbackTitle }}</h3>
                        <div class="{{ $textBodyWidthClasses }} {{ $compositionBodyShellClasses }}">
                            <p class="{{ $bodyTextClasses }} {{ $bannerBodyClass }}">{{ $body ?: $fallbackBody }}</p>
                        </div>
                        <div class="{{ $opportunityCardsWrapperClasses }} {{ $textBodyWidthClasses }}">
                            @foreach($salesOpportunityItems as $opportunityItem)
                                <div class="flex min-w-[140px] items-start gap-3">
                                    <span class="inline-flex shrink-0 items-center justify-center">
                                        @if($opportunityItem['custom_icon_url'])
                                            <img src="{{ $opportunityItem['custom_icon_url'] }}" alt="" class="h-9 w-9 object-contain sm:h-10 sm:w-10 {{ $opportunityItem['custom_icon_shape_class'] }}">
                                        @elseif($preview)
                                            <span class="text-[1.9rem] font-black leading-none sm:text-[2.1rem] {{ $opportunityItem['icon_classes'] }}">{{ $opportunityItem['preview_glyph'] }}</span>
                                        @else
                                            <iconify-icon icon="{{ $opportunityItem['icon'] }}" class="text-[2rem] sm:text-[2.2rem] {{ $opportunityItem['icon_classes'] }}"></iconify-icon>
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] {{ $bannerMutedClass }}">{{ $opportunityItem['label'] }}</p>
                                        <p class="mt-1 text-sm font-semibold {{ $bannerTextClass }}">{{ $opportunityItem['value'] }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @if($compositionLeadItem)
                            <div class="{{ $compositionLeadCardClasses }}">
                                <div class="flex items-start gap-3">
                                    <span class="inline-flex shrink-0 items-center justify-center">
                                        @if($preview)
                                            <span class="text-[2rem] font-black leading-none sm:text-[2.2rem] {{ $compositionLeadItem['icon_classes'] }}">{{ $compositionLeadItem['preview_glyph'] }}</span>
                                        @else
                                            <iconify-icon icon="{{ $compositionLeadItem['icon'] }}" class="text-[2.2rem] sm:text-[2.4rem] {{ $compositionLeadItem['icon_classes'] }}"></iconify-icon>
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] {{ $bannerMutedClass }}">{{ $compositionLeadItem['label'] }}</p>
                                        <p class="mt-1 text-base font-semibold {{ $bannerTextClass }} sm:text-lg">{{ $compositionLeadItem['value'] }}</p>
                                        @if($compositionLeadItem['description'])
                                            <p class="mt-1 text-sm {{ $bannerBodyClass }}">{{ $compositionLeadItem['description'] }}</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if($compositionStyle === 'modular' && count($compositionSupportItems) > 0)
                            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                                @foreach($compositionSupportItems as $supportItem)
                                    <div class="{{ $compositionSupportCardClasses }}">
                                        <div class="flex items-start gap-3">
                                            <span class="inline-flex shrink-0 items-center justify-center">
                                                @if($preview)
                                                    <span class="text-[1.8rem] font-black leading-none sm:text-[2rem] {{ $supportItem['icon_classes'] }}">{{ $supportItem['preview_glyph'] }}</span>
                                                @else
                                                    <iconify-icon icon="{{ $supportItem['icon'] }}" class="text-[1.9rem] sm:text-[2.1rem] {{ $supportItem['icon_classes'] }}"></iconify-icon>
                                                @endif
                                            </span>
                                            <div class="min-w-0">
                                                <p class="text-[10px] font-semibold uppercase tracking-[0.16em] {{ $bannerMutedClass }}">{{ $supportItem['label'] }}</p>
                                                <p class="mt-1 text-sm font-semibold {{ $bannerTextClass }}">{{ $supportItem['value'] }}</p>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @if($hasCta)
                        <div class="{{ $compositionCtaZoneClasses }} flex w-full {{ $alignmentCtaClass }}">
                            <x-public-menu-promotion-cta :label="$ctaLabel" :url="$ctaUrl" :preview="$preview" :classes="$ctaClasses" :shrink="true" />
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@elseif($variant === 'split')
    <section {{ $attributes->merge(['style' => $bannerStyle])->class(['relative isolate overflow-hidden rounded-[34px] border p-5 shadow-[0_24px_60px_rgba(15,23,42,0.12)] sm:p-7', $contentPanelClasses, $sectionDecorationClasses]) }}>
        <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-14 h-40 w-40 rounded-full blur-3xl {{ $topOrbClasses }}"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 -left-10 h-36 w-36 rounded-full blur-3xl {{ $bottomOrbClasses }}"></div>
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-80 {{ $surfaceWashClasses }}"></div>
        @if($showPatternOverlay)
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 1px 1px, rgba(255,255,255,0.45) 1px, transparent 0); background-size: 18px 18px;"></div>
        @endif
        <div class="{{ $splitShellClasses }}">
            <div class="flex flex-col justify-center {{ $alignmentItemClass }} {{ $textContainerClasses }} {{ $backgroundContentClusterClasses }}">
                <x-public-menu-promotion-meta :badge="$badge" :badge-classes="$contentBadgeClasses" :show-mode-badge="$showModeBadge" :mode-label="$displayModeLabel" :mode-badge-classes="$contentModeBadgeClasses" :schedule-label="$scheduleLabel" :muted-classes="$contentMutedClass" :preview="$preview" />
                <h3 class="mt-3 font-['Fraunces'] font-semibold leading-tight {{ $contentTitleClasses }} {{ $contentTextClass }} {{ $compositionTitleAccentClasses }}">{{ $title ?: $fallbackTitle }}</h3>
                <div class="{{ $textBodyWidthClasses }} {{ $compositionBodyShellClasses }}">
                    <p class="{{ $bodyTextClasses }} {{ $contentBodyClass }}">{{ $body ?: $fallbackBody }}</p>
                </div>
                <div class="{{ $opportunityCardsWrapperClasses }} {{ $textBodyWidthClasses }}">
                    @foreach($salesOpportunityItems as $opportunityItem)
                        <div class="flex min-w-[140px] items-start gap-3">
                            <span class="inline-flex shrink-0 items-center justify-center">
                                @if($opportunityItem['custom_icon_url'])
                                    <img src="{{ $opportunityItem['custom_icon_url'] }}" alt="" class="h-9 w-9 object-contain sm:h-10 sm:w-10 {{ $opportunityItem['custom_icon_shape_class'] }}">
                                @elseif($preview)
                                    <span class="text-[1.9rem] font-black leading-none sm:text-[2.1rem] {{ $opportunityItem['icon_classes'] }}">{{ $opportunityItem['preview_glyph'] }}</span>
                                @else
                                    <iconify-icon icon="{{ $opportunityItem['icon'] }}" class="text-[2rem] sm:text-[2.2rem] {{ $opportunityItem['icon_classes'] }}"></iconify-icon>
                                @endif
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] {{ $contentMutedClass }}">{{ $opportunityItem['label'] }}</p>
                                <p class="mt-1 text-sm font-semibold {{ $contentTextClass }}">{{ $opportunityItem['value'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if($compositionLeadItem)
                    <div class="{{ $compositionLeadCardClasses }} {{ $textBodyWidthClasses }}">
                        <div class="flex items-start gap-3">
                            <span class="inline-flex shrink-0 items-center justify-center">
                                @if($preview)
                                    <span class="text-[2rem] font-black leading-none sm:text-[2.2rem] {{ $compositionLeadItem['icon_classes'] }}">{{ $compositionLeadItem['preview_glyph'] }}</span>
                                @else
                                    <iconify-icon icon="{{ $compositionLeadItem['icon'] }}" class="text-[2.2rem] sm:text-[2.4rem] {{ $compositionLeadItem['icon_classes'] }}"></iconify-icon>
                                @endif
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] {{ $contentMutedClass }}">{{ $compositionLeadItem['label'] }}</p>
                                <p class="mt-1 text-base font-semibold {{ $contentTextClass }} sm:text-lg">{{ $compositionLeadItem['value'] }}</p>
                                @if($compositionLeadItem['description'])
                                    <p class="mt-1 text-sm {{ $contentBodyClass }}">{{ $compositionLeadItem['description'] }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
                @if($compositionStyle === 'modular' && count($compositionSupportItems) > 0)
                    <div class="mt-5 grid gap-3 sm:grid-cols-2">
                        @foreach($compositionSupportItems as $supportItem)
                            <div class="{{ $compositionSupportCardClasses }}">
                                <div class="flex items-start gap-3">
                                    <span class="inline-flex shrink-0 items-center justify-center">
                                        @if($preview)
                                            <span class="text-[1.8rem] font-black leading-none sm:text-[2rem] {{ $supportItem['icon_classes'] }}">{{ $supportItem['preview_glyph'] }}</span>
                                        @else
                                            <iconify-icon icon="{{ $supportItem['icon'] }}" class="text-[1.9rem] sm:text-[2.1rem] {{ $supportItem['icon_classes'] }}"></iconify-icon>
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-semibold uppercase tracking-[0.16em] {{ $contentMutedClass }}">{{ $supportItem['label'] }}</p>
                                        <p class="mt-1 text-sm font-semibold {{ $contentTextClass }}">{{ $supportItem['value'] }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
                @if($hasCta)
                    <div class="{{ $compositionCtaZoneClasses }} flex w-full flex-wrap items-center gap-3 {{ $alignmentCtaClass }}">
                        <x-public-menu-promotion-cta :label="$ctaLabel" :url="$ctaUrl" :preview="$preview" :classes="$ctaClasses" />
                    </div>
                @endif
            </div>
            @if($showsVisualColumn)
                <div class="{{ $imageFrameWrapperClasses }}">
                    @if($resolvedImageUrl)
                        <div class="relative isolate {{ $imageFrameClasses }}">
                            <div aria-hidden="true" class="absolute inset-0 translate-x-3 translate-y-3 rounded-[30px] bg-gradient-to-br blur-2xl {{ $imageHaloClasses }}"></div>
                            <div class="relative h-full w-full overflow-hidden rounded-[30px] border p-2 shadow-[0_22px_48px_rgba(15,23,42,0.16)] {{ $imageShellClasses }}">
                                <img src="{{ $resolvedImageUrl }}" alt="{{ $title ?: $fallbackTitle }}" class="h-full w-full rounded-[24px] {{ $imageObjectClass }} object-center">
                                @if($compositionStyle === 'commercial')
                                    <div class="absolute left-4 top-4 rounded-full bg-white/88 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-900 shadow-sm">{{ $compositionBadgeLabel }}</div>
                                @elseif($compositionStyle === 'modular')
                                    <div class="absolute bottom-4 left-4 right-4 flex flex-wrap gap-2">
                                        @if($ctaLabel)
                                            <div class="inline-flex items-center gap-2 rounded-2xl bg-white/84 px-3 py-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-stone-700">
                                                <iconify-icon icon="mdi:cursor-default-click-outline" class="text-sm text-sky-500"></iconify-icon>
                                                {{ $ctaLabel }}
                                            </div>
                                        @endif
                                        @if($scheduleLabel)
                                            <div class="inline-flex items-center gap-2 rounded-2xl bg-white/84 px-3 py-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-stone-700">
                                                <iconify-icon icon="mdi:clock-outline" class="text-sm text-emerald-500"></iconify-icon>
                                                Activa
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="relative isolate {{ $imageFrameClasses }}">
                            <div aria-hidden="true" class="absolute inset-0 translate-x-3 translate-y-3 rounded-[30px] bg-gradient-to-br blur-2xl {{ $imageHaloClasses }}"></div>
                            <div class="relative flex h-full w-full items-center justify-center rounded-[30px] border p-6 shadow-[0_22px_48px_rgba(15,23,42,0.16)] {{ $imageShellClasses }}">
                                <iconify-icon icon="{{ $styles['icon'] }}" class="text-[3rem] {{ $styles['iconColor'] }}"></iconify-icon>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </section>
@else
    <section {{ $attributes->merge(['style' => $bannerStyle])->class(['relative isolate overflow-hidden rounded-[34px] border p-6 shadow-[0_24px_60px_rgba(15,23,42,0.12)] sm:p-8', $contentPanelClasses, $sectionDecorationClasses]) }}>
        <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-14 h-44 w-44 rounded-full blur-3xl {{ $topOrbClasses }}"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 -left-8 h-40 w-40 rounded-full blur-3xl {{ $bottomOrbClasses }}"></div>
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-80 {{ $surfaceWashClasses }}"></div>
        @if($showPatternOverlay)
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 1px 1px, rgba(255,255,255,0.45) 1px, transparent 0); background-size: 18px 18px;"></div>
        @endif
        <div class="{{ $spotlightShellClasses }}">
            <div class="max-w-3xl flex flex-col justify-center {{ $alignmentItemClass }} {{ $textContainerClasses }} {{ $backgroundContentClusterClasses }}">
                <x-public-menu-promotion-meta :badge="$badge" :badge-classes="$contentBadgeClasses" :show-mode-badge="$showModeBadge" :mode-label="$displayModeLabel" :mode-badge-classes="$contentModeBadgeClasses" :schedule-label="$scheduleLabel" :muted-classes="$contentMutedClass" :preview="$preview" />

                <h3 class="mt-3 font-['Fraunces'] font-semibold leading-tight {{ $contentTitleClasses }} {{ $contentTextClass }} {{ $compositionTitleAccentClasses }}">{{ $title ?: $fallbackTitle }}</h3>
                <div class="{{ $textBodyWidthClasses }} {{ $compositionBodyShellClasses }}">
                    <p class="{{ $bodyTextClasses }} {{ $contentBodyClass }}">{{ $body ?: $fallbackBody }}</p>
                </div>
                <div class="{{ $opportunityCardsWrapperClasses }} {{ $textBodyWidthClasses }}">
                    @foreach($salesOpportunityItems as $opportunityItem)
                        <div class="flex min-w-[140px] items-start gap-3">
                            <span class="inline-flex shrink-0 items-center justify-center">
                                @if($opportunityItem['custom_icon_url'])
                                    <img src="{{ $opportunityItem['custom_icon_url'] }}" alt="" class="h-9 w-9 object-contain sm:h-10 sm:w-10 {{ $opportunityItem['custom_icon_shape_class'] }}">
                                @elseif($preview)
                                    <span class="text-[1.9rem] font-black leading-none sm:text-[2.1rem] {{ $opportunityItem['icon_classes'] }}">{{ $opportunityItem['preview_glyph'] }}</span>
                                @else
                                    <iconify-icon icon="{{ $opportunityItem['icon'] }}" class="text-[2rem] sm:text-[2.2rem] {{ $opportunityItem['icon_classes'] }}"></iconify-icon>
                                @endif
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] {{ $contentMutedClass }}">{{ $opportunityItem['label'] }}</p>
                                <p class="mt-1 text-sm font-semibold {{ $contentTextClass }}">{{ $opportunityItem['value'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if($compositionLeadItem)
                    <div class="{{ $compositionLeadCardClasses }} {{ $textBodyWidthClasses }}">
                        <div class="flex items-start gap-3">
                            <span class="inline-flex shrink-0 items-center justify-center">
                                @if($preview)
                                    <span class="text-[2rem] font-black leading-none sm:text-[2.2rem] {{ $compositionLeadItem['icon_classes'] }}">{{ $compositionLeadItem['preview_glyph'] }}</span>
                                @else
                                    <iconify-icon icon="{{ $compositionLeadItem['icon'] }}" class="text-[2.2rem] sm:text-[2.4rem] {{ $compositionLeadItem['icon_classes'] }}"></iconify-icon>
                                @endif
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] {{ $contentMutedClass }}">{{ $compositionLeadItem['label'] }}</p>
                                <p class="mt-1 text-base font-semibold {{ $contentTextClass }} sm:text-lg">{{ $compositionLeadItem['value'] }}</p>
                                @if($compositionLeadItem['description'])
                                    <p class="mt-1 text-sm {{ $contentBodyClass }}">{{ $compositionLeadItem['description'] }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
                @if($compositionStyle === 'modular' && count($compositionSupportItems) > 0)
                    <div class="mt-5 grid gap-3 sm:grid-cols-2">
                        @foreach($compositionSupportItems as $supportItem)
                            <div class="{{ $compositionSupportCardClasses }}">
                                <div class="flex items-start gap-3">
                                    <span class="inline-flex shrink-0 items-center justify-center">
                                        @if($preview)
                                            <span class="text-[1.8rem] font-black leading-none sm:text-[2rem] {{ $supportItem['icon_classes'] }}">{{ $supportItem['preview_glyph'] }}</span>
                                        @else
                                            <iconify-icon icon="{{ $supportItem['icon'] }}" class="text-[1.9rem] sm:text-[2.1rem] {{ $supportItem['icon_classes'] }}"></iconify-icon>
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-semibold uppercase tracking-[0.16em] {{ $contentMutedClass }}">{{ $supportItem['label'] }}</p>
                                        <p class="mt-1 text-sm font-semibold {{ $contentTextClass }}">{{ $supportItem['value'] }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($hasCta)
                    <div class="{{ $compositionCtaZoneClasses }} flex w-full flex-wrap items-center gap-3 {{ $alignmentCtaClass }}">
                        <x-public-menu-promotion-cta :label="$ctaLabel" :url="$ctaUrl" :preview="$preview" :classes="$ctaClasses" />
                    </div>
                @endif
            </div>

            @if($showsVisualColumn)
                @if($resolvedImageUrl)
                    <div class="{{ $imageFrameWrapperClasses }}">
                        <div class="relative isolate {{ $imageFrameClasses }}">
                            <div aria-hidden="true" class="absolute inset-0 translate-x-3 translate-y-3 rounded-[32px] bg-gradient-to-br blur-2xl {{ $imageHaloClasses }}"></div>
                            <div class="relative h-full w-full overflow-hidden rounded-[32px] border p-2 shadow-[0_24px_52px_rgba(15,23,42,0.16)] {{ $imageShellClasses }}">
                                <img src="{{ $resolvedImageUrl }}" alt="{{ $title ?: $fallbackTitle }}" class="h-full w-full rounded-[26px] {{ $imageObjectClass }} object-center">
                                @if($compositionStyle === 'commercial')
                                    <div class="absolute left-4 top-4 rounded-full bg-white/88 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-900 shadow-sm">{{ $compositionBadgeLabel }}</div>
                                @elseif($compositionStyle === 'modular')
                                    <div class="absolute bottom-4 left-4 right-4 flex flex-wrap gap-2">
                                        @if($ctaLabel)
                                            <div class="inline-flex items-center gap-2 rounded-2xl bg-white/84 px-3 py-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-stone-700">
                                                <iconify-icon icon="mdi:cursor-default-click-outline" class="text-sm text-sky-500"></iconify-icon>
                                                {{ $ctaLabel }}
                                            </div>
                                        @endif
                                        @if($scheduleLabel)
                                            <div class="inline-flex items-center gap-2 rounded-2xl bg-white/84 px-3 py-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-stone-700">
                                                <iconify-icon icon="mdi:clock-outline" class="text-sm text-emerald-500"></iconify-icon>
                                                Activa
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    <div class="{{ $imageFrameWrapperClasses }}">
                        <div class="relative isolate {{ $imageFrameClasses }}">
                            <div aria-hidden="true" class="absolute inset-0 translate-x-3 translate-y-3 rounded-[32px] bg-gradient-to-br blur-2xl {{ $imageHaloClasses }}"></div>
                            <div class="relative flex h-full w-full items-center justify-center rounded-[32px] border p-6 shadow-[0_24px_52px_rgba(15,23,42,0.16)] {{ $imageShellClasses }}">
                                <div class="text-center">
                                    <div class="mx-auto flex items-center justify-center gap-3">
                                        @foreach($placeholderIconCluster as $clusterIcon)
                                            <span class="inline-flex items-center justify-center">
                                                @if($preview)
                                                    <span class="text-[2.4rem] font-black leading-none sm:text-[2.8rem] {{ $clusterIcon['icon_classes'] }}">{{ $clusterIcon['preview_glyph'] }}</span>
                                                @else
                                                    <iconify-icon icon="{{ $clusterIcon['icon'] }}" class="text-[2.6rem] sm:text-[3rem] {{ $clusterIcon['icon_classes'] }}"></iconify-icon>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                    <p class="mt-4 text-sm font-semibold {{ $styles['text'] }}">{{ $fallbackEmptyTitle }}</p>
                                    <p class="mt-2 text-sm {{ $usesDarkTheme ? 'text-white' : 'text-stone-600' }}">{{ $fallbackEmptyBody }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </section>
@endif