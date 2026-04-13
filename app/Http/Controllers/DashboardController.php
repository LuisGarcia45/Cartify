<?php

namespace App\Http\Controllers;

use App\Models\RestaurantStaffAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $restaurant = $request->user()->restaurant;

        $publicMenuUrl = null;
        $stats = null;
        $checklist = [];

        if ($restaurant) {
            $publicMenuUrl = route('public.menu', ['restaurant' => $restaurant->slug]);

            $categoriesCount = $restaurant->categories()->count();
            $productsCount = $restaurant->products()->count();
            $categoriesWithoutProducts = $restaurant->categories()->whereDoesntHave('products')->count();
            $isRestaurantAdmin = $request->user()->hasRestaurantRole([
                RestaurantStaffAssignment::ROLE_OWNER,
                RestaurantStaffAssignment::ROLE_MANAGER,
            ], $restaurant);

            $stats = [
                'categories' => $categoriesCount,
                'products' => $productsCount,
                'categories_without_products' => $categoriesWithoutProducts,
            ];

            if ($isRestaurantAdmin) {
                $checklist = [
                    [
                        'done' => (bool) $restaurant->logo,
                        'label' => 'Sube el logo de tu restaurante',
                        'href' => route('restaurant.edit'),
                    ],
                    [
                        'done' => filled($restaurant->whatsapp_number),
                        'label' => 'Indica un número de WhatsApp para pedidos o consultas',
                        'href' => route('restaurant.edit'),
                    ],
                    [
                        'done' => $categoriesCount > 0,
                        'label' => 'Crea al menos una categoría en tu carta',
                        'href' => route('menu.index'),
                    ],
                    [
                        'done' => $productsCount > 0,
                        'label' => 'Añade productos con precio y descripción',
                        'href' => route('menu.index'),
                    ],
                ];

                if ($categoriesCount > 0) {
                    $checklist[] = [
                        'done' => $categoriesWithoutProducts === 0,
                        'label' => 'Añade productos a las categorías que aún estén vacías',
                        'href' => route('menu.index'),
                    ];
                }
            }
        }

        return view('dashboard', [
            'restaurant' => $restaurant,
            'publicMenuUrl' => $publicMenuUrl,
            'stats' => $stats,
            'checklist' => $checklist,
        ]);
    }
}
