<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\View\View;

class PublicMenuController extends Controller
{
    /**
     * Mostrar el menú público
     * Si viene con parámetro QR, identifica la mesa
     */
    public function show(Restaurant $restaurant, ?string $qr = null): View
    {
        $restaurant->load([
            'promotions' => fn ($query) => $query
                ->select([
                    'id',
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
                    'image_fit',
                    'decoration_style',
                    'is_active',
                    'sort_order',
                ])
                ->with(['category:id,restaurant_id,name'])
                ->activeForPublicMenu()
                ->ordered(),
        ]);

        $canUseTableOrdering = $restaurant->user
            && $restaurant->user->hasFeature(User::FEATURE_TABLE_QR)
            && $restaurant->user->hasFeature(User::FEATURE_SELF_ORDERING);

        // Buscar la mesa si viene el parámetro QR
        $table = null;
        if ($qr && $canUseTableOrdering) {
            $table = $restaurant->tables()
                ->select(['id', 'restaurant_id', 'number', 'qr_code', 'status'])
                ->where('qr_code', $qr)
                ->first();
        }

        $canPlaceTableOrder = $table?->canCreateOrder() ?? false;
        $tableOrderingMessage = $table && ! $canPlaceTableOrder
            ? $table->orderCreationErrorMessage()
            : null;

        // Obtener categorías con productos disponibles
        $categories = $restaurant->categories()
            ->select(['id', 'restaurant_id', 'name', 'sort_order'])
            ->whereHas('products', fn ($query) => $query->available())
            ->with(['products' => fn ($query) => $query
                ->available()
                ->orderBy('name')
                ->select(['id', 'category_id', 'name', 'description', 'price', 'image_path'])])
            ->orderBy('sort_order')
            ->get();

        $productCount = (int) $restaurant->products()
            ->available()
            ->count();

        $startingPrice = $restaurant->products()
            ->available()
            ->min('price');

        $combos = $restaurant->combos()
            ->select(['id', 'restaurant_id', 'name', 'description', 'price', 'image_path', 'is_available', 'sort_order'])
            ->with([
                'comboItems' => fn ($query) => $query
                    ->select(['id', 'combo_id', 'product_id', 'quantity', 'sort_order'])
                    ->with(['product:id,name,is_available,tracks_stock,stock_quantity']),
            ])
            ->available()
            ->get()
            ->filter(fn ($combo) => $combo->isPubliclyVisible())
            ->values();

        return view('public.menu', [
            'restaurant' => $restaurant,
            'categories' => $categories,
            'combos' => $combos,
            'productCount' => $productCount,
            'startingPrice' => $startingPrice !== null ? (float) $startingPrice : null,
            'table' => $table,
            'canPlaceTableOrder' => $canPlaceTableOrder,
            'tableOrderingMessage' => $tableOrderingMessage,
        ]);
    }
}
