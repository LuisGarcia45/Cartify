<x-app-layout>
    @php
        $currentUser = auth()->user();
        $isRestaurantOwner = $restaurant ? $currentUser->hasRestaurantRole(\App\Models\RestaurantStaffAssignment::ROLE_OWNER, $restaurant) : false;
        $isRestaurantManager = $restaurant ? $currentUser->hasRestaurantRole(\App\Models\RestaurantStaffAssignment::ROLE_MANAGER, $restaurant) : false;
        $isRestaurantAdmin = $isRestaurantOwner || $isRestaurantManager;
        $canManageTables = $restaurant
            && $currentUser->hasFeatureForRestaurant(\App\Models\User::FEATURE_TABLE_MANAGEMENT, $restaurant)
            && $currentUser->hasRestaurantRole([\App\Models\RestaurantStaffAssignment::ROLE_OWNER, \App\Models\RestaurantStaffAssignment::ROLE_MANAGER, \App\Models\RestaurantStaffAssignment::ROLE_WAITER], $restaurant);
        $canUseWaiterPanel = $restaurant
            && $currentUser->hasFeatureForRestaurant(\App\Models\User::FEATURE_WAITER_PANEL, $restaurant)
            && $currentUser->hasRestaurantRole([\App\Models\RestaurantStaffAssignment::ROLE_OWNER, \App\Models\RestaurantStaffAssignment::ROLE_MANAGER, \App\Models\RestaurantStaffAssignment::ROLE_WAITER], $restaurant);
        $canManageOrders = $restaurant
            && $currentUser->hasFeatureForRestaurant(\App\Models\User::FEATURE_ORDER_MANAGEMENT, $restaurant)
            && $currentUser->hasRestaurantRole([\App\Models\RestaurantStaffAssignment::ROLE_OWNER, \App\Models\RestaurantStaffAssignment::ROLE_MANAGER, \App\Models\RestaurantStaffAssignment::ROLE_KITCHEN], $restaurant);
        $shouldUseKitchenSurface = $restaurant
            && $currentUser->hasRestaurantRole(\App\Models\RestaurantStaffAssignment::ROLE_KITCHEN, $restaurant)
            && ! $currentUser->hasRestaurantRole([\App\Models\RestaurantStaffAssignment::ROLE_OWNER, \App\Models\RestaurantStaffAssignment::ROLE_MANAGER], $restaurant);
        $canManagePayments = $restaurant
            && $currentUser->hasFeatureForRestaurant(\App\Models\User::FEATURE_ORDER_MANAGEMENT, $restaurant)
            && $currentUser->hasRestaurantRole([\App\Models\RestaurantStaffAssignment::ROLE_OWNER, \App\Models\RestaurantStaffAssignment::ROLE_MANAGER, \App\Models\RestaurantStaffAssignment::ROLE_CASHIER], $restaurant);
        $canSeeReports = $restaurant
            && $isRestaurantAdmin
            && $currentUser->hasFeatureForRestaurant(\App\Models\User::FEATURE_ADVANCED_REPORTS, $restaurant);
        $canManageMultipleRestaurants = $currentUser->hasOwnedFeature(\App\Models\User::FEATURE_MULTI_BRANCH)
            || ($currentUser->hasFeature(\App\Models\User::FEATURE_MULTI_BRANCH) && $currentUser->accessibleRestaurantsCount() > 1);
    @endphp

    <x-slot name="header">
        <div class="app-page-title-row">
            <span class="app-page-icon" aria-hidden="true">
                <iconify-icon icon="mdi:home-analytics"></iconify-icon>
            </span>
            <div>
                <p class="system-kicker">Vista general</p>
                <h2 class="text-3xl font-semibold leading-tight text-[color:var(--app-ink)]">{{ __('Inicio') }}</h2>
                <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Una vista mas clara del sistema para controlar menu, accesos y operacion diaria.</p>
            </div>
        </div>
    </x-slot>

    <div class="system-page" data-dashboard-page>
        @if(!$restaurant)
            <div class="system-empty">
                <span class="app-empty-icon" aria-hidden="true">
                    <iconify-icon icon="mdi:store-alert-outline"></iconify-icon>
                </span>
                <span class="app-heading-chip">Configuracion pendiente</span>
                <h3 class="mt-4 text-2xl font-semibold text-[color:var(--app-ink)]">No hay un restaurante vinculado a tu cuenta</h3>
                <p class="mt-3 max-w-xl text-sm leading-7 text-[color:var(--app-muted)]">
                    @if($canManageMultipleRestaurants)
                        Crea o selecciona un restaurante para recuperar el contexto operativo de esta cuenta.
                    @else
                        Esta cuenta todavia no tiene un restaurante base asignado. Revisa con soporte o con el administrador del sistema para completar la activacion.
                    @endif
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    @if($canManageMultipleRestaurants)
                        <a href="{{ route('restaurants.manage') }}" class="app-primary-btn gap-2 text-sm"><iconify-icon icon="mdi:store-plus-outline" class="text-lg"></iconify-icon>Gestionar restaurantes</a>
                    @endif
                    <a href="{{ route('profile') }}" class="app-muted-btn gap-2 text-sm"><iconify-icon icon="mdi:account-circle-outline" class="text-lg"></iconify-icon>Revisar mi cuenta</a>
                </div>
            </div>
        @else
            <section class="system-panel">
                <div class="system-panel-body">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <p class="system-kicker">Enlace publico</p>
                            <h3 class="mt-2 text-xl font-semibold text-[color:var(--app-ink)]">{{ $restaurant->name }}</h3>
                            <p class="mt-2 text-sm text-[color:var(--app-muted)]">{{ $currentUser->restaurantRoleLabel($restaurant) }} · {{ $currentUser->restaurantRoleSummary($restaurant) }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2 shrink-0">
                            @if($isRestaurantAdmin)
                            <a href="{{ route('menu.index') }}" class="app-primary-btn gap-2 text-sm"><iconify-icon icon="mdi:book-open-page-variant-outline" class="text-lg"></iconify-icon>Editar mi menu</a>
                            <a href="{{ route('restaurant.edit') }}" class="app-muted-btn gap-2 text-sm"><iconify-icon icon="mdi:store-cog-outline" class="text-lg"></iconify-icon>Ajustes del local</a>
                            @if($isRestaurantOwner)
                            <a href="{{ route('restaurant.staff.index') }}" class="app-muted-btn gap-2 text-sm"><iconify-icon icon="mdi:account-hard-hat-outline" class="text-lg"></iconify-icon>Personal</a>
                            @endif
                            @endif
                        </div>
                    </div>

                    <div class="mt-5 flex flex-col gap-3 lg:flex-row lg:items-center">
                        <code class="system-code flex-1 break-all" id="dashboard-public-url">{{ $publicMenuUrl }}</code>
                        <div class="flex gap-2 shrink-0">
                            <button type="button" data-action="copy-dashboard-public-url" class="app-muted-btn gap-2 text-sm">
                                <iconify-icon icon="mdi:content-copy" class="text-lg"></iconify-icon>
                                Copiar enlace
                            </button>
                            <a href="{{ $publicMenuUrl }}" target="_blank" rel="noopener noreferrer" class="app-primary-btn gap-2 text-sm">
                                <iconify-icon icon="mdi:open-in-new" class="text-lg"></iconify-icon>
                                Abrir
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            @if($stats)
                <div class="system-grid-3">
                    <div class="app-stat-card rounded-[28px] p-6">
                        <div class="app-stat-head">
                            <p class="text-sm text-[color:var(--app-muted)]">Categorias</p>
                            <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:shape-outline"></iconify-icon></span>
                        </div>
                        <p class="mt-2 text-3xl font-semibold text-[color:var(--app-ink)]">{{ $stats['categories'] }}</p>
                    </div>
                    <div class="app-stat-card rounded-[28px] p-6">
                        <div class="app-stat-head">
                            <p class="text-sm text-[color:var(--app-muted)]">Productos</p>
                            <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:food-outline"></iconify-icon></span>
                        </div>
                        <p class="mt-2 text-3xl font-semibold text-[color:var(--app-ink)]">{{ $stats['products'] }}</p>
                    </div>
                    <div class="app-stat-card rounded-[28px] p-6">
                        <div class="app-stat-head">
                            <p class="text-sm text-[color:var(--app-muted)]">Categorias vacias</p>
                            <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:alert-circle-outline"></iconify-icon></span>
                        </div>
                        <p class="mt-2 text-3xl font-semibold {{ $stats['categories_without_products'] > 0 ? 'text-amber-600' : 'text-[color:var(--app-ink)]' }}">{{ $stats['categories_without_products'] }}</p>
                    </div>
                </div>
            @endif

            <div class="system-grid-2">
                @if($checklist !== [])
                <section class="system-panel">
                    <div class="system-panel-head">
                        <p class="system-kicker">Checklist</p>
                        <h3 class="mt-2 text-xl font-semibold text-[color:var(--app-ink)]">Siguientes pasos</h3>
                        <p class="mt-2 text-sm text-[color:var(--app-muted)]">Completa estos puntos para dejar la carta lista y operativa.</p>
                    </div>
                    <ul class="divide-y divide-[color:var(--app-stroke)]">
                        @foreach($checklist as $item)
                            <li class="flex items-start gap-3 px-6 py-4">
                                @if($item['done'])
                                    <span class="mt-0.5 flex h-5 w-5 flex-shrink-0 items-center justify-center rounded-full bg-[color:var(--app-success)]" title="Hecho">
                                        <svg class="h-3 w-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    </span>
                                @else
                                    <span class="mt-0.5 h-5 w-5 flex-shrink-0 rounded-full border-2 border-[rgba(37,99,235,0.4)] bg-[rgba(37,99,235,0.08)]" title="Pendiente"></span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm {{ $item['done'] ? 'text-[color:var(--app-muted)] line-through' : 'text-[color:var(--app-ink)]' }}">{{ $item['label'] }}</p>
                                    @if(!$item['done'])
                                        <a href="{{ $item['href'] }}" class="system-outline-link mt-1 inline-block">Ir</a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
                @endif

                <section class="system-panel-soft">
                    <div class="system-panel-body">
                        <p class="system-kicker">Accesos</p>
                        <h3 class="mt-2 text-xl font-semibold text-[color:var(--app-ink)]">Atajos del sistema</h3>
                        <p class="mt-2 text-sm text-[color:var(--app-muted)]">Entra mas rapido a las pestañas mas usadas sin perder contexto visual.</p>
                        <div class="system-actions mt-6">
                            @if($isRestaurantAdmin)
                                <a href="{{ route('menu.index') }}" class="app-primary-btn gap-2 text-xs uppercase tracking-widest"><iconify-icon icon="mdi:book-open-page-variant-outline" class="text-base"></iconify-icon>Mi menu</a>
                                <a href="{{ route('restaurant.edit') }}" class="app-muted-btn gap-2 text-xs uppercase tracking-widest"><iconify-icon icon="mdi:store-cog-outline" class="text-base"></iconify-icon>Mi restaurante</a>
                                @if($isRestaurantOwner)
                                <a href="{{ route('restaurant.staff.index') }}" class="app-muted-btn gap-2 text-xs uppercase tracking-widest"><iconify-icon icon="mdi:account-hard-hat-outline" class="text-base"></iconify-icon>Personal</a>
                                @endif
                            @endif
                            <a href="{{ route('profile') }}" class="app-muted-btn gap-2 text-xs uppercase tracking-widest"><iconify-icon icon="mdi:account-circle-outline" class="text-base"></iconify-icon>Mi cuenta</a>
                            @if($canManageTables)
                                <a href="{{ route('tables.index') }}" class="app-muted-btn gap-2 text-xs uppercase tracking-widest"><iconify-icon icon="mdi:table-furniture" class="text-base"></iconify-icon>Mesas</a>
                            @endif
                            @if($canUseWaiterPanel)
                                <a href="{{ route('waiter.panel') }}" class="app-muted-btn gap-2 text-xs uppercase tracking-widest"><iconify-icon icon="mdi:room-service-outline" class="text-base"></iconify-icon>Panel mesero</a>
                            @endif
                            @if($canManageOrders)
                                <a href="{{ $shouldUseKitchenSurface ? route('kitchen.index') : route('orders.index') }}" class="app-muted-btn gap-2 text-xs uppercase tracking-widest"><iconify-icon icon="mdi:clipboard-list-outline" class="text-base"></iconify-icon>{{ $shouldUseKitchenSurface ? 'Cocina' : 'Pedidos' }}</a>
                            @endif
                            @if($canManagePayments)
                                <a href="{{ route('payments.index') }}" class="app-muted-btn gap-2 text-xs uppercase tracking-widest"><iconify-icon icon="mdi:cash-register" class="text-base"></iconify-icon>Cobros</a>
                            @endif
                            @if($canSeeReports)
                                <a href="{{ route('reports.index') }}" class="app-muted-btn gap-2 text-xs uppercase tracking-widest"><iconify-icon icon="mdi:chart-box-outline" class="text-base"></iconify-icon>Reportes</a>
                            @endif
                            @if($canManageMultipleRestaurants)
                                <a href="{{ route('restaurants.manage') }}" class="app-muted-btn gap-2 text-xs uppercase tracking-widest"><iconify-icon icon="mdi:source-branch" class="text-base"></iconify-icon>Mis restaurantes</a>
                            @endif
                        </div>
                    </div>
                </section>
            </div>
        @endif
    </div>
</x-app-layout>
