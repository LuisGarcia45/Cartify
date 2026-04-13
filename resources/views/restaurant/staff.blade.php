<x-app-layout>
    @php
        $managerAction = request()->query('manager_action');
        $isEditingManager = $managerAction === 'edit' && $currentManager;
        $isReplacingManager = $managerAction === 'replace';
        $canManageMultipleRestaurants = auth()->user()->hasOwnedFeature(\App\Models\User::FEATURE_MULTI_BRANCH);
        $prefilledRole = old('role', ($isEditingManager || $isReplacingManager) ? \App\Models\RestaurantStaffAssignment::ROLE_MANAGER : '');
        $prefilledName = old('name', $isEditingManager ? $currentManager->name : '');
        $prefilledEmail = old('email', $isEditingManager ? $currentManager->email : '');
    @endphp
    <x-slot name="header">
        <div>
            <p class="system-kicker">Equipo de sucursal</p>
            <h2 class="text-3xl font-semibold leading-tight text-[color:var(--app-ink)]">Personal de {{ $restaurant->name }}</h2>
            <p class="text-sm text-[color:var(--app-muted)]">Asigna usuarios operativos a esta sucursal con un rol independiente del resto de locales.</p>
        </div>
    </x-slot>

    <div class="system-page grid gap-6 xl:grid-cols-[25rem,1fr]">
        <section id="staff-assignment-form" class="app-shell-panel rounded-3xl p-6">
            <div class="mb-6">
                <span class="app-heading-chip">Nuevo acceso</span>
                <h3 class="mt-3 text-lg font-semibold text-[color:var(--app-ink)]">{{ $isEditingManager ? 'Editar gerente' : ($isReplacingManager ? 'Reemplazar gerente' : 'Asignar personal') }}</h3>
                <p class="mt-1 text-sm text-[color:var(--app-muted)]">Si el correo ya existe, se reutiliza la cuenta y solo se actualiza su rol dentro de esta sucursal.</p>
            </div>

            @if($isEditingManager)
                <div class="mb-5 rounded-2xl border border-[rgba(15,50,104,0.12)] bg-[rgba(27,86,184,0.08)] px-4 py-3 text-sm text-[color:var(--app-brand-deep)]">
                    Estás cargando al gerente actual para revisar o actualizar su asignación dentro de esta sucursal.
                </div>
            @elseif($isReplacingManager)
                <div class="mb-5 rounded-2xl border border-[rgba(180,83,9,0.18)] bg-[rgba(254,243,199,0.7)] px-4 py-3 text-sm text-amber-900">
                    Al guardar un nuevo gerente, la cuenta gerente actual dejará de ocupar ese cargo en esta sucursal.
                </div>
            @endif

            <form method="POST" action="{{ route('restaurant.staff.store') }}" class="space-y-5">
                @csrf
                @if($isReplacingManager)
                    <input type="hidden" name="replace_current_manager" value="1">
                @endif

                <div>
                    <x-input-label for="name" :value="__('Nombre completo')" class="text-sm font-semibold text-slate-700" />
                    <x-text-input id="name" name="name" type="text" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" :value="$prefilledName" />
                    <p class="mt-1 text-xs text-slate-500">Obligatorio solo si el usuario aún no existe.</p>
                    <x-input-error class="mt-2" :messages="$errors->get('name')" />
                </div>

                <div>
                    <x-input-label for="email" :value="__('Correo')" class="text-sm font-semibold text-slate-700" />
                    <x-text-input id="email" name="email" type="email" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" :value="$prefilledEmail" required />
                    <x-input-error class="mt-2" :messages="$errors->get('email')" />
                </div>

                <div>
                    <x-input-label for="role" :value="__('Rol operativo')" class="text-sm font-semibold text-slate-700" />
                    <select id="role" name="role" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" required>
                        <option value="">Selecciona un rol</option>
                        @foreach($roleOptions as $role => $label)
                            <option value="{{ $role }}" @selected($prefilledRole === $role)>{{ $label }}</option>
                        @endforeach
                    </select>
                        <x-input-error class="mt-2" :messages="$errors->get('role')" />
                        <p class="mt-1 text-xs text-slate-500">La sucursal puede tener un solo gerente activo a la vez.</p>
                </div>

                <div>
                    <x-input-label for="password" :value="__('Contraseña inicial')" class="text-sm font-semibold text-slate-700" />
                    <x-text-input id="password" name="password" type="password" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" />
                    <p class="mt-1 text-xs text-slate-500">Obligatoria solo cuando se crea una cuenta nueva.</p>
                    <x-input-error class="mt-2" :messages="$errors->get('password')" />
                </div>

                <div>
                    <x-input-label for="password_confirmation" :value="__('Confirmar contraseña')" class="text-sm font-semibold text-slate-700" />
                    <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" />
                </div>

                <x-primary-button class="w-full justify-center py-3 text-sm">
                    Guardar asignación
                </x-primary-button>
            </form>
        </section>

        <section class="space-y-5">
            <div class="app-shell-panel-soft overflow-hidden rounded-3xl">
                <div class="px-6 py-6">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-muted)]">Sucursal activa</p>
                    <h3 class="mt-1 text-2xl font-semibold text-[color:var(--app-ink)]">{{ $restaurant->name }}</h3>
                    <p class="mt-1 text-sm text-[color:var(--app-muted)]">Las asignaciones se aplican solo a esta sucursal. Si la cuenta también trabaja en otra sede, debe vincularse desde esa sede de forma independiente.</p>
                </div>
            </div>

            <div class="rounded-3xl border border-[rgba(15,50,104,0.12)] bg-[linear-gradient(135deg,rgba(235,245,255,0.98),rgba(224,242,254,0.92))] p-5 shadow-[0_14px_30px_rgba(15,50,104,0.08)]">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-brand)]">Gerencia actual</p>
                        @if($currentManager)
                            <h3 class="mt-2 text-xl font-semibold text-[color:var(--app-ink)]">{{ $currentManager->name }}</h3>
                            <p class="mt-1 text-sm text-[color:var(--app-muted)]">{{ $currentManager->email }}</p>
                            <p class="mt-3 text-sm text-[color:var(--app-muted)]">Esta cuenta lidera la operación diaria de esta sucursal por debajo del propietario.</p>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <a href="{{ route('restaurant.staff.index', ['manager_action' => 'edit']) }}#staff-assignment-form" class="app-muted-btn gap-2 text-sm">
                                    <iconify-icon icon="mdi:pencil-outline" class="text-lg"></iconify-icon>
                                    Editar gerente
                                </a>
                                <a href="{{ route('restaurant.staff.index', ['manager_action' => 'replace']) }}#staff-assignment-form" class="app-primary-btn gap-2 text-sm">
                                    <iconify-icon icon="mdi:account-switch-outline" class="text-lg"></iconify-icon>
                                    Reemplazar gerente
                                </a>
                                <a href="#staff-member-{{ $currentManager->id }}" class="app-muted-btn gap-2 text-sm">
                                    <iconify-icon icon="mdi:account-eye-outline" class="text-lg"></iconify-icon>
                                    Ver ficha
                                </a>
                            </div>
                        @else
                            <h3 class="mt-2 text-xl font-semibold text-[color:var(--app-ink)]">Sin gerente asignado</h3>
                            <p class="mt-3 text-sm text-[color:var(--app-muted)]">Designa un gerente para marcar un responsable operativo visible en esta sucursal.</p>
                            <div class="mt-4">
                                <a href="{{ route('restaurant.staff.index', ['manager_action' => 'replace']) }}#staff-assignment-form" class="app-primary-btn gap-2 text-sm">
                                    <iconify-icon icon="mdi:account-plus-outline" class="text-lg"></iconify-icon>
                                    Asignar gerente
                                </a>
                            </div>
                        @endif
                    </div>
                    <span class="inline-flex rounded-full bg-[linear-gradient(135deg,#0f3268,#1b56b8)] px-3 py-1 text-xs font-semibold text-white">Gerente</span>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                @foreach($roleOptions as $role => $label)
                    <div class="rounded-3xl border border-[color:var(--app-stroke)] bg-white/92 p-5 shadow-[0_14px_30px_rgba(20,53,96,0.05)]">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-muted)]">{{ $label }}</p>
                        <p class="mt-2 text-3xl font-semibold text-[color:var(--app-ink)]">{{ (int) ($roleBreakdown[$role] ?? 0) }}</p>
                        <p class="mt-2 text-sm text-[color:var(--app-muted)]">{{ \App\Models\RestaurantStaffAssignment::roleSummary($role) }}</p>
                    </div>
                @endforeach
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                @forelse($staffMembers as $staffMember)
                    <article id="staff-member-{{ $staffMember->id }}" class="rounded-3xl border border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.96),rgba(241,247,252,0.94))] p-5 shadow-[0_14px_30px_rgba(20,53,96,0.07)]">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <h4 class="truncate text-lg font-semibold text-[color:var(--app-ink)]">{{ $staffMember->name }}</h4>
                                <p class="mt-1 text-sm text-[color:var(--app-muted)]">{{ $staffMember->email }}</p>
                                <span class="mt-3 inline-flex rounded-full {{ $staffMember->pivot->role === \App\Models\RestaurantStaffAssignment::ROLE_MANAGER ? 'bg-[linear-gradient(135deg,#0f3268,#1b56b8)] text-white' : 'bg-[rgba(27,86,184,0.12)] text-[color:var(--app-brand-deep)]' }} px-3 py-1 text-xs font-semibold">
                                    {{ \App\Models\RestaurantStaffAssignment::roleLabel($staffMember->pivot->role) }}
                                </span>
                                @if($staffMember->pivot->role === \App\Models\RestaurantStaffAssignment::ROLE_MANAGER)
                                    <p class="mt-2 text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-brand)]">Responsable visible de esta sucursal</p>
                                @endif
                                <p class="mt-3 text-sm text-[color:var(--app-muted)]">{{ \App\Models\RestaurantStaffAssignment::roleSummary($staffMember->pivot->role) }}</p>
                                @if($canManageMultipleRestaurants)
                                    <p class="mt-2 text-xs text-[color:var(--app-muted)]">Asignaciones totales en otras sucursales: {{ max(0, $staffMember->staff_assignments_count - 1) }}</p>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('restaurant.staff.destroy', $staffMember) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-2xl bg-[rgba(200,75,92,0.12)] px-4 py-2 text-sm font-medium text-[color:var(--app-danger)] transition hover:bg-[rgba(200,75,92,0.18)]">
                                    Retirar
                                </button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="rounded-3xl border border-dashed border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.96),rgba(241,247,252,0.94))] px-6 py-10 text-center text-sm text-[color:var(--app-muted)] md:col-span-2">
                        Esta sucursal todavía no tiene personal operativo asignado.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>