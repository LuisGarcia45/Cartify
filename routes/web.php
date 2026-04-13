<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\RestaurantManagementController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PublicMenuController;
use App\Http\Controllers\ManagedRestaurantController;
use App\Http\Controllers\PromotionsController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\RestaurantStaffController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TableController;
use App\Http\Controllers\ReportsController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/m/{restaurant:slug}', [PublicMenuController::class, 'show'])->name('public.menu');
Route::get('/m/{restaurant:slug}/{qr?}', [PublicMenuController::class, 'show'])->name('menu.table');

Route::post('/m/{restaurant:slug}/order', [OrderController::class, 'store'])->name('order.store');

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('profile', 'profile')->name('profile');
    Route::middleware('feature:multi_branch')->group(function () {
        Route::get('/my-restaurants', [ManagedRestaurantController::class, 'index'])->name('restaurants.manage');
        Route::post('/my-restaurants', [ManagedRestaurantController::class, 'store'])->name('restaurants.store');
        Route::post('/my-restaurants/{restaurant}/switch', [ManagedRestaurantController::class, 'switch'])->name('restaurants.switch');
        Route::post('/my-restaurants/{restaurant}/manager/replace', [ManagedRestaurantController::class, 'openManagerReplacement'])->name('restaurants.manager-replace');
    });
});

Route::middleware(['auth', 'verified', 'restaurant.user'])->group(function () {
    Route::middleware('restaurant.role:owner,manager')->group(function () {
        Route::get('/restaurant', [RestaurantController::class, 'edit'])->name('restaurant.edit');
        Route::put('/restaurant', [RestaurantController::class, 'update'])->name('restaurant.update');
        Route::get('/restaurant/qr', [RestaurantController::class, 'showQR'])->name('restaurant.qr');
        Route::get('/restaurant/qr/download', [RestaurantController::class, 'downloadQR'])->name('restaurant.qr.download');

        Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
        Route::get('/promotions', [PromotionsController::class, 'index'])->name('promotions.index');
        Route::post('/menu/categories', [MenuController::class, 'storeCategory'])->name('menu.categories.store');
        Route::put('/menu/categories/{category}', [MenuController::class, 'updateCategory'])->name('menu.categories.update');
        Route::delete('/menu/categories/{category}', [MenuController::class, 'destroyCategory'])->name('menu.categories.destroy');
        Route::get('/menu/categories/{category}', [MenuController::class, 'showCategory'])->name('menu.category');
        Route::post('/menu/categories/{category}/products', [MenuController::class, 'storeProduct'])->name('menu.products.store');
        Route::put('/menu/products/{product}', [MenuController::class, 'updateProduct'])->name('menu.products.update');
        Route::delete('/menu/products/{product}', [MenuController::class, 'destroyProduct'])->name('menu.products.destroy');
        Route::post('/menu/products/{product}/toggle', [MenuController::class, 'toggleAvailability'])->name('menu.products.toggle');
    });

    Route::middleware('restaurant.role:owner')->group(function () {
        Route::get('/restaurant/staff', [RestaurantStaffController::class, 'index'])->name('restaurant.staff.index');
        Route::post('/restaurant/staff', [RestaurantStaffController::class, 'store'])->name('restaurant.staff.store');
        Route::delete('/restaurant/staff/{user}', [RestaurantStaffController::class, 'destroy'])->name('restaurant.staff.destroy');
    });

    Route::middleware('feature:table_management')->group(function () {
        Route::middleware('restaurant.role:owner,manager,waiter')->group(function () {
            Route::resource('tables', TableController::class);
        });
    });

    Route::middleware('feature:table_qr')->group(function () {
        Route::middleware('restaurant.role:owner,manager,waiter')->group(function () {
            Route::get('tables/{table}/qr', [TableController::class, 'showQR'])->name('tables.qr');
            Route::get('tables/{table}/qr/download', [TableController::class, 'downloadQR'])->name('tables.qr.download');
            Route::get('tables/qr/download-all', [TableController::class, 'downloadAllQRs'])->name('tables.qr.download-all');
        });
    });

    Route::middleware('feature:order_management')->group(function () {
        Route::middleware('restaurant.role:owner,manager')->group(function () {
            Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        });

        Route::middleware('restaurant.role:owner,manager,kitchen')->group(function () {
            Route::view('/kitchen', 'kitchen.index')->name('kitchen.index');
            Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');
        });

        Route::middleware('restaurant.role:owner,manager')->group(function () {
            Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
        });

        Route::middleware('restaurant.role:owner,manager,cashier')->group(function () {
            Route::patch('/orders/{order}/paid', [OrderController::class, 'markAsPaid'])->name('orders.mark-paid');
            Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
            Route::patch('/payments/{order}/collect', [PaymentController::class, 'collect'])->name('payments.collect');
            Route::get('/payments/{order}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
        });
    });

    Route::middleware('feature:advanced_reports')->group(function () {
        Route::middleware('restaurant.role:owner,manager')->group(function () {
            Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
            Route::get('/reports/data', [ReportsController::class, 'data'])->name('reports.data');
            Route::get('/reports/export-excel', [ReportsController::class, 'exportExcel'])->name('reports.export-excel');
            Route::get('/reports/export-pdf', [ReportsController::class, 'exportPdf'])->name('reports.export-pdf');
        });
    });
    
    // Panel de Mesero (UI con Livewire)
    Route::middleware('feature:waiter_panel')->group(function () {
        Route::middleware('restaurant.role:owner,manager,waiter')->group(function () {
            Route::view('/waiter', 'waiter.panel')->name('waiter.panel');
        });
    });
});

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('/restaurants', [RestaurantManagementController::class, 'index'])->name('restaurants.index');
        Route::post('/restaurants', [RestaurantManagementController::class, 'store'])->name('restaurants.store');
        Route::delete('/restaurants/{restaurant}', [RestaurantManagementController::class, 'destroy'])->name('restaurants.destroy');

        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/access-level', [UserManagementController::class, 'updateAccessLevel'])->name('users.access-level');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    });

require __DIR__.'/auth.php';