<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'admins' => User::query()->where('is_admin', true)->count(),
                'owners' => User::query()->where('is_admin', false)->count(),
                'restaurants' => Restaurant::query()->count(),
                'active_orders' => Order::query()->active()->count(),
            ],
            'latestRestaurants' => Restaurant::query()
                ->with('user')
                ->withCount(['tables', 'orders'])
                ->latest()
                ->take(6)
                ->get(),
            'latestUsers' => User::query()
                ->with('restaurants')
                ->withCount('restaurants')
                ->latest()
                ->take(6)
                ->get(),
        ]);
    }
}