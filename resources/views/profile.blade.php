<x-app-layout>
    @php
        $currentUser = auth()->user();
        $activeRestaurant = $currentUser?->restaurant;
        $accessibleRestaurants = $currentUser?->accessibleRestaurantsCollection() ?? collect();
        $canSwitchBranches = $currentUser && ($currentUser->hasOwnedFeature(\App\Models\User::FEATURE_MULTI_BRANCH) || $accessibleRestaurants->count() > 1);
    @endphp
    <x-slot name="header">
        <div>
            <p class="system-kicker">Cuenta</p>
            <h2 class="text-3xl font-semibold leading-tight text-[color:var(--app-ink)]">{{ __('Perfil') }}</h2>
            <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Gestiona tu informacion personal, credenciales y configuracion de seguridad desde una interfaz mas consistente.</p>
        </div>
    </x-slot>

    <div class="system-page">
        <div class="system-grid gap-6">
            <div class="system-panel-soft overflow-hidden">
                <div class="system-panel-body">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <p class="system-kicker">Contexto operativo</p>
                            <h3 class="mt-2 text-xl font-semibold text-[color:var(--app-ink)]">Rol y sucursal activa</h3>
                            @if($activeRestaurant)
                                <p class="mt-2 text-sm text-[color:var(--app-muted)]">{{ $activeRestaurant->name }} · {{ $currentUser->restaurantRoleLabel($activeRestaurant) }} · {{ $currentUser->restaurantRoleSummary($activeRestaurant) }}</p>
                            @else
                                <p class="mt-2 text-sm text-[color:var(--app-muted)]">No hay una sucursal activa en esta sesión.</p>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if($canSwitchBranches)
                                <a href="{{ route('restaurants.manage') }}" class="app-muted-btn gap-2 text-sm">
                                    <iconify-icon icon="mdi:source-branch" class="text-lg"></iconify-icon>
                                    Gestionar sucursales
                                </a>
                            @endif
                            @if($activeRestaurant && $currentUser->hasRestaurantRole(\App\Models\RestaurantStaffAssignment::ROLE_OWNER, $activeRestaurant))
                                <a href="{{ route('restaurant.staff.index') }}" class="app-primary-btn gap-2 text-sm">
                                    <iconify-icon icon="mdi:account-hard-hat-outline" class="text-lg"></iconify-icon>
                                    Gestionar personal
                                </a>
                            @endif
                        </div>
                    </div>

                    @if($accessibleRestaurants->isNotEmpty())
                        <div class="mt-6 grid gap-4 lg:grid-cols-2">
                            @foreach($accessibleRestaurants as $restaurant)
                                <article class="rounded-[24px] border border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.98),rgba(240,247,255,0.94))] p-5 shadow-[0_14px_30px_rgba(15,50,104,0.08)]">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <h4 class="text-lg font-semibold text-[color:var(--app-ink)]">{{ $restaurant->name }}</h4>
                                            <p class="mt-1 text-sm text-[color:var(--app-muted)]">{{ $currentUser->restaurantRoleLabel($restaurant) }} · {{ $currentUser->restaurantRoleSummary($restaurant) }}</p>
                                            <p class="mt-2 text-xs font-medium text-[color:var(--app-muted)]">
                                                Gerente: {{ $restaurant->managerAssignment?->user?->name ?? 'Sin gerente asignado' }}
                                            </p>
                                        </div>
                                        @if($activeRestaurant && $activeRestaurant->is($restaurant))
                                            <span class="app-badge app-badge-brand">Activa</span>
                                        @endif
                                    </div>

                                    <div class="mt-4 flex flex-wrap gap-2">
                                        @if($canSwitchBranches)
                                            <form method="POST" action="{{ route('restaurants.switch', $restaurant) }}">
                                                @csrf
                                                <button type="submit" class="app-muted-btn gap-2 text-sm">
                                                    <iconify-icon icon="mdi:swap-horizontal" class="text-lg"></iconify-icon>
                                                    {{ $activeRestaurant && $activeRestaurant->is($restaurant) ? 'Mantener activa' : 'Cambiar a esta sucursal' }}
                                                </button>
                                            </form>
                                        @endif
                                        @if($currentUser->hasRestaurantRole(\App\Models\RestaurantStaffAssignment::ROLE_OWNER, $restaurant))
                                            <a href="{{ $activeRestaurant && $activeRestaurant->is($restaurant) ? route('restaurant.staff.index') : route('restaurants.manage') }}" class="app-primary-btn gap-2 text-sm">
                                                <iconify-icon icon="mdi:account-group-outline" class="text-lg"></iconify-icon>
                                                Ver equipo
                                            </a>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="system-panel">
                <div class="system-panel-body max-w-2xl">
                    <livewire:profile.update-profile-information-form />
                </div>
            </div>

            <div class="system-panel">
                <div class="system-panel-body max-w-2xl">
                    <livewire:profile.update-password-form />
                </div>
            </div>

            <div class="system-panel">
                <div class="system-panel-body max-w-2xl">
                    <livewire:profile.delete-user-form />
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
