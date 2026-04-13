<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect(route('login', absolute: false), navigate: true);
    }
}; ?>

@php
    $currentUser = auth()->user();
    $isAdmin = $currentUser?->isAdmin() ?? false;
    $restaurantNav = $currentUser?->restaurant;
    $homeRoute = $isAdmin ? route('admin.dashboard') : route('dashboard');
    $managedRestaurantsCount = $isAdmin ? 0 : ($currentUser?->accessibleRestaurantsCount() ?? 0);
    $isRestaurantOwner = $restaurantNav ? ($currentUser?->hasRestaurantRole(\App\Models\RestaurantStaffAssignment::ROLE_OWNER, $restaurantNav) ?? false) : false;
    $isRestaurantManager = $restaurantNav ? ($currentUser?->hasRestaurantRole(\App\Models\RestaurantStaffAssignment::ROLE_MANAGER, $restaurantNav) ?? false) : false;
    $isRestaurantAdmin = $isRestaurantOwner || $isRestaurantManager;
    $canManageMultipleRestaurants = $currentUser
        ? ($currentUser->hasOwnedFeature(\App\Models\User::FEATURE_MULTI_BRANCH)
            || ($currentUser->hasFeature(\App\Models\User::FEATURE_MULTI_BRANCH) && $currentUser->accessibleRestaurantsCount() > 1))
        : false;
    $canManageTables = $restaurantNav
        && ($currentUser?->hasFeatureForRestaurant(\App\Models\User::FEATURE_TABLE_MANAGEMENT, $restaurantNav) ?? false)
        && ($currentUser?->hasRestaurantRole([\App\Models\RestaurantStaffAssignment::ROLE_OWNER, \App\Models\RestaurantStaffAssignment::ROLE_MANAGER, \App\Models\RestaurantStaffAssignment::ROLE_WAITER], $restaurantNav) ?? false);
    $canUseWaiterPanel = $restaurantNav
        && ($currentUser?->hasFeatureForRestaurant(\App\Models\User::FEATURE_WAITER_PANEL, $restaurantNav) ?? false)
        && ($currentUser?->hasRestaurantRole([\App\Models\RestaurantStaffAssignment::ROLE_OWNER, \App\Models\RestaurantStaffAssignment::ROLE_MANAGER, \App\Models\RestaurantStaffAssignment::ROLE_WAITER], $restaurantNav) ?? false);
    $canManageOrders = $restaurantNav
        && ($currentUser?->hasFeatureForRestaurant(\App\Models\User::FEATURE_ORDER_MANAGEMENT, $restaurantNav) ?? false)
        && ($currentUser?->hasRestaurantRole([\App\Models\RestaurantStaffAssignment::ROLE_OWNER, \App\Models\RestaurantStaffAssignment::ROLE_MANAGER, \App\Models\RestaurantStaffAssignment::ROLE_KITCHEN], $restaurantNav) ?? false);
    $shouldUseKitchenSurface = $restaurantNav
        && ($currentUser?->hasRestaurantRole(\App\Models\RestaurantStaffAssignment::ROLE_KITCHEN, $restaurantNav) ?? false)
        && ! ($currentUser?->hasRestaurantRole([\App\Models\RestaurantStaffAssignment::ROLE_OWNER, \App\Models\RestaurantStaffAssignment::ROLE_MANAGER], $restaurantNav) ?? false);
    $canManagePayments = $restaurantNav
        && ($currentUser?->hasFeatureForRestaurant(\App\Models\User::FEATURE_ORDER_MANAGEMENT, $restaurantNav) ?? false)
        && ($currentUser?->hasRestaurantRole([\App\Models\RestaurantStaffAssignment::ROLE_OWNER, \App\Models\RestaurantStaffAssignment::ROLE_MANAGER, \App\Models\RestaurantStaffAssignment::ROLE_CASHIER], $restaurantNav) ?? false);
    $canSeeReports = $restaurantNav
        && $isRestaurantAdmin
        && ($currentUser?->hasFeatureForRestaurant(\App\Models\User::FEATURE_ADVANCED_REPORTS, $restaurantNav) ?? false);
@endphp

<nav
    x-data="{
        open: false,
        canScrollLeft: false,
        canScrollRight: false,
        init() {
            this.$nextTick(() => this.updateNavScroll());
            window.addEventListener('resize', () => this.updateNavScroll());
        },
        updateNavScroll() {
            const el = this.$refs.desktopNavScroll;

            if (!el) {
                this.canScrollLeft = false;
                this.canScrollRight = false;
                return;
            }

            this.canScrollLeft = el.scrollLeft > 8;
            this.canScrollRight = el.scrollLeft + el.clientWidth < el.scrollWidth - 8;
        },
        scrollDesktopNav(direction) {
            const el = this.$refs.desktopNavScroll;

            if (!el) {
                return;
            }

            el.scrollBy({
                left: direction * 220,
                behavior: 'smooth',
            });

            setTimeout(() => this.updateNavScroll(), 220);
        }
    }"
    class="sticky top-0 z-40 bg-[linear-gradient(180deg,rgba(11,35,77,0.96),rgba(22,63,134,0.94),rgba(34,88,176,0.92))] text-white shadow-[0_16px_42px_rgba(10,31,68,0.28)] backdrop-blur-xl">
    <!-- Primary Navigation Menu -->
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-2 py-3">
            <div class="flex items-center justify-between gap-3">
                <div class="flex min-w-0 flex-1 items-center gap-3 overflow-visible">

                    @if($isAdmin)
                        <div class="hidden min-w-0 max-w-[15rem] items-center gap-3 rounded-2xl bg-[rgba(255,255,255,0.12)] px-3 py-2 shadow-[inset_0_1px_0_rgba(255,255,255,0.08)] xl:flex">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[rgba(255,255,255,0.16)] text-white shadow-sm">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.418-3.134 8.168-7 9-3.866-.832-7-4.582-7-9V7l7-4z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.5l1.5 1.5 3.5-4" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white/68">Administracion</p>
                                <div class="group relative min-w-0 overflow-visible">
                                    <span class="block truncate text-sm font-semibold text-white">Administrador del sistema</span>
                                    <div class="pointer-events-none absolute left-0 top-full z-50 mt-3 w-max max-w-[22rem] -translate-y-1 rounded-2xl border border-slate-800/90 bg-slate-950/95 px-3 py-2 text-xs font-medium leading-5 text-white opacity-0 shadow-[0_18px_45px_rgba(15,23,42,0.28)] transition duration-150 group-hover:translate-y-0 group-hover:opacity-100">
                                        <div class="absolute -top-1.5 left-4 h-3 w-3 rotate-45 rounded-[2px] border-l border-t border-slate-800/90 bg-slate-950/95"></div>
                                        Administrador del sistema
                                    </div>
                                </div>
                            </div>
                        </div>
                    @elseif($restaurantNav)
                        <div class="hidden min-w-0 max-w-[14rem] items-center gap-3 rounded-2xl bg-[rgba(255,255,255,0.12)] px-3 py-2 shadow-[inset_0_1px_0_rgba(255,255,255,0.08)] lg:flex xl:max-w-[18rem]">
                            @if($restaurantNav->logo)
                                <img src="{{ asset('storage/'.$restaurantNav->logo) }}"
                                     alt=""
                                     class="h-10 w-10 shrink-0 rounded-xl object-contain bg-white/95 shadow-sm"
                                     width="36"
                                     height="36">
                            @endif
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white/68">Restaurante</p>
                                <div class="group relative min-w-0 overflow-visible">
                                    <span class="block truncate text-sm font-semibold text-white">{{ $restaurantNav->name }}</span>
                                    <div class="pointer-events-none absolute left-0 top-full z-50 mt-3 w-max max-w-[22rem] -translate-y-1 rounded-2xl border border-slate-800/90 bg-slate-950/95 px-3 py-2 text-xs font-medium leading-5 text-white opacity-0 shadow-[0_18px_45px_rgba(15,23,42,0.28)] transition duration-150 group-hover:translate-y-0 group-hover:opacity-100">
                                        <div class="absolute -top-1.5 left-4 h-3 w-3 rotate-45 rounded-[2px] border-l border-t border-slate-800/90 bg-slate-950/95"></div>
                                        {{ $restaurantNav->name }}
                                    </div>
                                </div>
                                <span class="block truncate text-xs text-white/68">{{ $currentUser->restaurantRoleLabel($restaurantNav) }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Settings Dropdown -->
                <div class="hidden shrink-0 sm:flex sm:items-center sm:gap-0">
                    <a href="{{ $homeRoute }}" class="shrink-0 w-[5.4rem]">
                                <x-application-logo class="block h-16 w-12 fill-current text-white" />
                    </a>
                    <x-dropdown align="right" width="48" class="-ms-1">
                        <!-- Logo app -->
                        <x-slot name="trigger">
                            <button class="inline-flex items-center gap-2 rounded-2xl bg-[rgba(255,255,255,0.12)] px-3 py-2 text-sm font-medium leading-4 text-white/82 shadow-[inset_0_1px_0_rgba(255,255,255,0.08)] transition hover:bg-[rgba(255,255,255,0.18)] hover:text-white focus:outline-none">
                                <div x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>

                                <div class="ms-1">
                                    <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile')">
                                {{ __('Perfil') }}
                            </x-dropdown-link>

                            <!-- Authentication -->
                            <button wire:click="logout" class="w-full text-start">
                                <x-dropdown-link>
                                    {{ __('Cerrar Sesion') }}
                                </x-dropdown-link>
                            </button>
                        </x-slot>
                    </x-dropdown>
                </div>

                <!-- Hamburger -->
                <div class="-me-2 flex items-center sm:hidden">
                    <button @click="open = ! open" class="inline-flex items-center justify-center rounded-2xl bg-[rgba(255,255,255,0.12)] p-2 text-white/82 shadow-[inset_0_1px_0_rgba(255,255,255,0.08)] transition hover:bg-[rgba(255,255,255,0.18)] hover:text-white focus:outline-none">
                        <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Navigation Links -->
            <div class="hidden sm:block">
                <div class="relative">
                    <button
                        type="button"
                        x-cloak
                        x-show="canScrollLeft"
                        x-on:click="scrollDesktopNav(-1)"
                        class="absolute left-2 top-1/2 z-10 -translate-y-1/2 rounded-2xl border border-white/16 bg-[rgba(9,27,58,0.82)] p-2 text-white/90 shadow-[0_14px_30px_rgba(10,31,68,0.24)] transition hover:bg-[rgba(9,27,58,0.96)] hover:text-white"
                        aria-label="Desplazar pestañas a la izquierda">
                        <iconify-icon icon="mdi:chevron-left" class="text-xl"></iconify-icon>
                    </button>

                    <button
                        type="button"
                        x-cloak
                        x-show="canScrollRight"
                        x-on:click="scrollDesktopNav(1)"
                        class="absolute right-2 top-1/2 z-10 -translate-y-1/2 rounded-2xl border border-white/16 bg-[rgba(9,27,58,0.82)] p-2 text-white/90 shadow-[0_14px_30px_rgba(10,31,68,0.24)] transition hover:bg-[rgba(9,27,58,0.96)] hover:text-white"
                        aria-label="Desplazar pestañas a la derecha">
                        <iconify-icon icon="mdi:chevron-right" class="text-xl"></iconify-icon>
                    </button>

                    <div class="pointer-events-none absolute inset-y-0 left-0 z-[1] w-16 rounded-l-[22px] bg-[linear-gradient(90deg,rgba(11,35,77,0.72),transparent)]" x-show="canScrollLeft"></div>
                    <div class="pointer-events-none absolute inset-y-0 right-0 z-[1] w-16 rounded-r-[22px] bg-[linear-gradient(270deg,rgba(11,35,77,0.72),transparent)]" x-show="canScrollRight"></div>

                    <div
                        x-ref="desktopNavScroll"
                        x-on:scroll="updateNavScroll()"
                        x-init="updateNavScroll()"
                        class="app-scrollbar-none flex min-w-0 items-center gap-1.5 overflow-x-auto overflow-y-visible rounded-[22px] bg-[rgba(255,255,255,0.08)] p-1.5 shadow-[inset_0_1px_0_rgba(255,255,255,0.08)]">
                        @if($isAdmin)
                            <x-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')" icon="mdi:view-dashboard-outline">
                                {{ __('Panel admin') }}
                            </x-nav-link>
                            <x-nav-link :href="route('admin.restaurants.index')" :active="request()->routeIs('admin.restaurants.*')" icon="mdi:storefront-outline">
                                {{ __('Restaurantes') }}
                            </x-nav-link>
                            <x-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')" icon="mdi:account-group-outline">
                                {{ __('Usuarios') }}
                            </x-nav-link>
                        @else
                            <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="mdi:home-variant-outline">
                                {{ __('Inicio') }}
                            </x-nav-link>
                            @if($restaurantNav && $isRestaurantAdmin)
                                <x-nav-link :href="route('restaurant.edit')" :active="request()->routeIs('restaurant.edit')" icon="mdi:store-cog-outline">
                                    {{ __('Mi restaurante') }}
                                </x-nav-link>
                                @if($isRestaurantOwner)
                                <x-nav-link :href="route('restaurant.staff.index')" :active="request()->routeIs('restaurant.staff.*')" icon="mdi:account-hard-hat-outline">
                                    {{ __('Personal') }}
                                </x-nav-link>
                                @endif
                                <x-nav-link :href="route('menu.index')" :active="request()->routeIs('menu.*')" icon="mdi:book-open-page-variant-outline">
                                    {{ __('Mi Menú') }}
                                </x-nav-link>
                                <x-nav-link :href="route('promotions.index')" :active="request()->routeIs('promotions.*')" icon="mdi:brightness-percent">
                                    {{ __('Promociones') }}
                                </x-nav-link>
                            @endif
                            @if($restaurantNav && $canManageTables)
                                <x-nav-link :href="route('tables.index')" :active="request()->routeIs('tables.*')" icon="mdi:table-furniture">
                                    {{ __('Mesas') }}
                                </x-nav-link>
                            @endif
                            @if($restaurantNav && $canUseWaiterPanel)
                                <x-nav-link :href="route('waiter.panel')" :active="request()->routeIs('waiter.*')" icon="mdi:room-service-outline">
                                    {{ __('Panel mesero') }}
                                </x-nav-link>
                            @endif
                            @if($restaurantNav && $canManageOrders)
                                <x-nav-link :href="$shouldUseKitchenSurface ? route('kitchen.index') : route('orders.index')" :active="request()->routeIs('orders.*') || request()->routeIs('kitchen.*')" icon="mdi:clipboard-list-outline">
                                    {{ $shouldUseKitchenSurface ? __('Cocina') : __('Pedidos') }}
                                </x-nav-link>
                            @endif
                            @if($restaurantNav && $canManagePayments)
                                <x-nav-link :href="route('payments.index')" :active="request()->routeIs('payments.*')" icon="mdi:cash-register">
                                    {{ __('Cobros') }}
                                </x-nav-link>
                            @endif
                            @if($restaurantNav && $canSeeReports)
                                <x-nav-link :href="route('reports.index')" :active="request()->routeIs('reports.*')" icon="mdi:chart-box-outline">
                                    {{ __('Reportes') }}
                                </x-nav-link>
                            @endif
                            @if($canManageMultipleRestaurants)
                                <x-nav-link :href="route('restaurants.manage')" :active="request()->routeIs('restaurants.manage')" icon="mdi:source-branch">
                                    {{ __('Mis restaurantes') }}
                                </x-nav-link>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden bg-[linear-gradient(180deg,rgba(15,45,97,0.98),rgba(23,63,131,0.98))] sm:hidden">
        @if($isAdmin)
            <div class="flex items-center gap-3 px-4 pb-3 pt-4">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[rgba(255,255,255,0.16)] text-white">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.418-3.134 8.168-7 9-3.866-.832-7-4.582-7-9V7l7-4z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.5l1.5 1.5 3.5-4" />
                    </svg>
                </div>
                <span class="truncate font-semibold text-white">Administrador del sistema</span>
            </div>
        @elseif($restaurantNav)
            <div class="flex items-center gap-3 px-4 pb-3 pt-4">
                @if($restaurantNav->logo)
                    <img src="{{ asset('storage/'.$restaurantNav->logo) }}"
                         alt=""
                         class="h-10 w-10 shrink-0 rounded-xl object-contain bg-white/95">
                @endif
                <div class="min-w-0">
                    <span class="block truncate font-semibold text-white">{{ $restaurantNav->name }}</span>
                    <span class="block text-xs text-white/70">{{ $currentUser->restaurantRoleLabel($restaurantNav) }}</span>
                    <span class="block text-[11px] text-white/58">{{ $currentUser->restaurantRoleSummary($restaurantNav) }}</span>
                    @if($managedRestaurantsCount > 1)
                        <span class="block text-xs text-white/70">{{ $managedRestaurantsCount }} restaurantes bajo gestion</span>
                    @endif
                </div>
            </div>
        @endif
        <div class="pt-2 pb-3 space-y-1">
            @if($isAdmin)
                <x-responsive-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')" icon="mdi:view-dashboard-outline">
                    {{ __('Panel admin') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.restaurants.index')" :active="request()->routeIs('admin.restaurants.*')" icon="mdi:storefront-outline">
                    {{ __('Restaurantes') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')" icon="mdi:account-group-outline">
                    {{ __('Usuarios') }}
                </x-responsive-nav-link>
            @else
                <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="mdi:home-variant-outline">
                    {{ __('Inicio') }}
                </x-responsive-nav-link>
                @if($restaurantNav && $isRestaurantAdmin)
                    <x-responsive-nav-link :href="route('restaurant.edit')" :active="request()->routeIs('restaurant.edit')" icon="mdi:store-cog-outline">
                        {{ __('Mi restaurante') }}
                    </x-responsive-nav-link>
                    @if($isRestaurantOwner)
                    <x-responsive-nav-link :href="route('restaurant.staff.index')" :active="request()->routeIs('restaurant.staff.*')" icon="mdi:account-hard-hat-outline">
                        {{ __('Personal') }}
                    </x-responsive-nav-link>
                    @endif
                    <x-responsive-nav-link :href="route('menu.index')" :active="request()->routeIs('menu.*')" icon="mdi:book-open-page-variant-outline">
                        {{ __('Mi Menú') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('promotions.index')" :active="request()->routeIs('promotions.*')" icon="mdi:brightness-percent">
                        {{ __('Promociones') }}
                    </x-responsive-nav-link>
                @endif
                @if($restaurantNav && $canManageTables)
                    <x-responsive-nav-link :href="route('tables.index')" :active="request()->routeIs('tables.*')" icon="mdi:table-furniture">
                        {{ __('Mesas') }}
                    </x-responsive-nav-link>
                @endif
                @if($restaurantNav && $canUseWaiterPanel)
                    <x-responsive-nav-link :href="route('waiter.panel')" :active="request()->routeIs('waiter.*')" icon="mdi:room-service-outline">
                        {{ __('Panel mesero') }}
                    </x-responsive-nav-link>
                @endif
                @if($restaurantNav && $canManageOrders)
                    <x-responsive-nav-link :href="$shouldUseKitchenSurface ? route('kitchen.index') : route('orders.index')" :active="request()->routeIs('orders.*') || request()->routeIs('kitchen.*')" icon="mdi:clipboard-list-outline">
                        {{ $shouldUseKitchenSurface ? __('Cocina') : __('Pedidos') }}
                    </x-responsive-nav-link>
                @endif
                @if($restaurantNav && $canManagePayments)
                    <x-responsive-nav-link :href="route('payments.index')" :active="request()->routeIs('payments.*')" icon="mdi:cash-register">
                        {{ __('Cobros') }}
                    </x-responsive-nav-link>
                @endif
                @if($restaurantNav && $canSeeReports)
                    <x-responsive-nav-link :href="route('reports.index')" :active="request()->routeIs('reports.*')" icon="mdi:chart-box-outline">
                        {{ __('Reportes') }}
                    </x-responsive-nav-link>
                @endif
                @if($canManageMultipleRestaurants)
                    <x-responsive-nav-link :href="route('restaurants.manage')" :active="request()->routeIs('restaurants.manage')" icon="mdi:source-branch">
                        {{ __('Mis restaurantes') }}
                    </x-responsive-nav-link>
                @endif
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="mt-3 border-t border-white/10 pb-1 pt-4">
            <div class="px-4">
                <div class="text-base font-medium text-white" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                <div class="text-sm font-medium text-white/68">{{ auth()->user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile')" :active="request()->routeIs('profile')" icon="mdi:account-circle-outline">
                    {{ __('Perfil') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <button wire:click="logout" class="w-full text-start">
                    <x-responsive-nav-link icon="mdi:logout">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </button>
            </div>
        </div>
    </div>
</nav>