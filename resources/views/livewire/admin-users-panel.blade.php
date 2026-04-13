<div
    class="space-y-6 py-8"
    x-data="{
        pendingUserDelete: null,
        requestUserDelete(id, name) {
            this.pendingUserDelete = { id, name };
            $dispatch('open-modal', 'confirm-admin-user-delete');
        },
        confirmUserDelete() {
            if (!this.pendingUserDelete) {
                return;
            }

            $wire.deleteUser(this.pendingUserDelete.id);
            $dispatch('close-modal', 'confirm-admin-user-delete');
            this.pendingUserDelete = null;
        }
    }"
>
    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        @foreach($accessLevels as $value => $label)
            <article class="app-stat-card rounded-3xl p-5">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-muted)]">{{ $planDefinitions[$value]['block'] ?? $label }}</p>
                <p class="mt-3 text-3xl font-semibold text-[color:var(--app-ink)]">{{ $accessLevelSummary[$value] ?? 0 }}</p>
                <p class="mt-2 text-sm font-medium text-[color:var(--app-ink)]/88">{{ $label }}</p>
            </article>
        @endforeach
    </section>

    <section class="app-shell-panel overflow-hidden rounded-3xl">
        <div class="border-b border-[color:var(--app-stroke)] px-6 py-4">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-[color:var(--app-ink)]">Listado de usuarios</h3>
                    <p class="text-sm text-[color:var(--app-muted)]">Los administradores no se pueden eliminar desde esta vista y los niveles se alinean con los planes del producto.</p>
                </div>
                <div class="text-sm text-[color:var(--app-muted)]">{{ $users->count() }} {{ Str::plural('usuario', $users->count()) }} registrados</div>
            </div>
        </div>

        <div class="divide-y divide-[color:var(--app-stroke)]">
            @forelse($users as $user)
                <article class="grid gap-4 px-6 py-5 lg:grid-cols-[1.2fr,auto] lg:items-center" wire:key="admin-user-{{ $user->id }}">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h4 class="truncate text-lg font-semibold text-[color:var(--app-ink)]">{{ $user->name }}</h4>
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $user->isAdmin() ? 'bg-[color:var(--app-brand-soft)] text-[color:var(--app-brand-deep)]' : 'bg-[rgba(97,117,138,0.12)] text-[color:var(--app-ink)]/78' }}">
                                {{ $user->accessLevelLabel() }}
                            </span>
                            @if($user->restaurants_count > 0)
                                <span class="app-badge app-badge-success">{{ $user->restaurants_count }} {{ Str::plural('restaurante', $user->restaurants_count) }}</span>
                            @endif
                        </div>
                        <p class="mt-2 text-sm text-[color:var(--app-muted)]">{{ $user->email }}</p>
                        <p class="mt-2 text-sm text-[color:var(--app-muted)]">{{ $user->accessLevelBlock() }}: {{ $user->accessLevelSummary() }}</p>
                        <p class="mt-1 text-xs uppercase tracking-[0.16em] text-[color:var(--app-muted)]/80">Alta: {{ $user->created_at->format('d/m/Y H:i') }}</p>
                    </div>

                    <div class="flex flex-wrap gap-3 lg:justify-end">
                        @if($user->id === auth()->id())
                            <span class="inline-flex items-center rounded-2xl border border-[color:var(--app-stroke)] px-4 py-2 text-sm font-medium text-[color:var(--app-muted)]/80">Tu cuenta</span>
                        @else
                            <div class="flex flex-wrap items-center gap-3">
                                <label class="sr-only" for="access_level_{{ $user->id }}">Nivel o plan</label>
                                <select id="access_level_{{ $user->id }}" wire:model="selectedAccessLevels.{{ $user->id }}" class="app-input rounded-2xl border border-[color:var(--app-stroke)] bg-white px-4 py-2 text-sm text-[color:var(--app-ink)] focus:border-[color:var(--app-brand)] focus:outline-none focus:ring-0">
                                    @foreach($accessLevels as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>

                                <button type="button" wire:click="updateAccessLevel({{ $user->id }})" wire:loading.attr="disabled" wire:target="updateAccessLevel({{ $user->id }})" class="app-muted-btn disabled:cursor-wait disabled:opacity-70">
                                    <span wire:loading.remove wire:target="updateAccessLevel({{ $user->id }})">Guardar plan</span>
                                    <span wire:loading wire:target="updateAccessLevel({{ $user->id }})">Guardando...</span>
                                </button>

                                <button type="button" x-on:click="requestUserDelete({{ $user->id }}, @js($user->name))" class="inline-flex items-center rounded-2xl bg-[rgba(200,75,92,0.12)] px-4 py-2 text-sm font-medium text-[color:var(--app-danger)] transition hover:bg-[rgba(200,75,92,0.18)]">
                                    Eliminar usuario
                                </button>
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="px-6 py-10 text-center text-sm text-[color:var(--app-muted)]">Todavia no hay usuarios registrados.</div>
            @endforelse
        </div>
    </section>

    <x-modal name="confirm-admin-user-delete" focusable maxWidth="lg">
        <div class="p-6 sm:p-7" x-on:close="pendingUserDelete = null">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[rgba(200,75,92,0.12)] text-[color:var(--app-danger)]">
                    <iconify-icon icon="mdi:account-remove-outline" class="text-[1.4rem]"></iconify-icon>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-danger)]">Eliminar usuario</p>
                    <h3 class="mt-1 text-xl font-semibold text-[color:var(--app-ink)]">Confirma esta eliminación</h3>
                    <p class="mt-3 text-sm leading-6 text-[color:var(--app-muted)]">
                        La cuenta de <span class="font-semibold text-[color:var(--app-ink)]" x-text="pendingUserDelete?.name ?? ''"></span> se eliminará del panel administrativo.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-end">
                <button type="button" x-on:click="pendingUserDelete = null; $dispatch('close-modal', 'confirm-admin-user-delete')" class="app-muted-btn justify-center px-5 py-3 text-sm font-medium">
                    Cancelar
                </button>
                <button type="button" x-on:click="confirmUserDelete()" class="rounded-2xl bg-[linear-gradient(135deg,#d35b68,#b33c4b)] px-5 py-3 text-sm font-semibold text-white transition hover:brightness-105">
                    Eliminar usuario
                </button>
            </div>
        </div>
    </x-modal>
</div>