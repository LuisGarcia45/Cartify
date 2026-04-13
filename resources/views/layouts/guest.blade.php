<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Cartify') }}</title>
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700;fraunces:600,700&display=swap" rel="stylesheet" />

        @livewireStyles

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-[linear-gradient(180deg,#edf4ff_0%,#f5fbff_32%,#eef8f3_100%)] font-sans antialiased text-stone-900">
        <div class="relative min-h-screen overflow-hidden">
            <div class="pointer-events-none absolute inset-0">
                <div class="absolute left-[-8rem] top-[-6rem] h-72 w-72 rounded-full bg-[rgba(37,99,235,0.18)] blur-3xl"></div>
                <div class="absolute right-[8%] top-[10%] h-64 w-64 rounded-full bg-[rgba(14,165,233,0.14)] blur-3xl"></div>
                <div class="absolute bottom-[-6rem] right-[-4rem] h-80 w-80 rounded-full bg-[rgba(15,118,110,0.14)] blur-3xl"></div>
                <div class="absolute bottom-[8%] left-[14%] h-52 w-52 rounded-full bg-[rgba(59,130,246,0.1)] blur-3xl"></div>
                <div class="absolute inset-x-0 top-0 h-48 bg-[linear-gradient(180deg,rgba(255,255,255,0.68),transparent)]"></div>
            </div>

            <div class="relative mx-auto flex min-h-screen w-full max-w-[1500px] items-center px-4 py-8 sm:px-6 lg:px-10 lg:py-10 2xl:max-w-[1640px]">
                <div class="grid w-full gap-6 lg:grid-cols-[1.08fr,0.92fr] lg:items-center xl:gap-10">
                    <section class="hidden lg:block">
                        <div class="mx-auto flex max-w-2xl flex-col items-center space-y-6 text-center lg:items-start lg:text-left">
                            <a href="/" class="auth-brand group flex min-w-0 items-center gap-4 rounded-[28px] px-2 py-2 transition sm:px-3">
                                <div class="auth-float relative flex h-[5.25rem] w-[5.25rem] shrink-0 items-center justify-center rounded-[26px] bg-[linear-gradient(135deg,rgba(59,130,246,0.22),rgba(37,99,235,0.14),rgba(14,165,233,0.16))] shadow-sm ring-1 ring-white/70">
                                    <div class="absolute inset-2 rounded-[20px] bg-white/90"></div>
                                    <x-application-logo class="relative h-[4.6rem] w-auto object-contain text-[color:var(--app-brand-deep)] drop-shadow-[0_10px_20px_rgba(15,23,42,0.16)]" />
                                </div>
                                <div class="min-w-0 text-left">
                                    <div class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-500">
                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-blue-50 text-blue-700">
                                            <iconify-icon icon="mdi:store-marker-outline" class="text-sm"></iconify-icon>
                                        </span>
                                        Restaurant OS
                                    </div>
                                    <p class="mt-1 bg-[linear-gradient(135deg,#1d4ed8,#2563eb,#0f766e)] bg-clip-text font-['Fraunces'] text-[1.9rem] font-semibold leading-none text-transparent">Cartify</p>
                                    <p class="mt-1 max-w-xl text-sm text-slate-500">Convierte visitas en pedidos y pedidos en una operacion mas rentable.</p>
                                </div>
                            </a>

                            <div class="space-y-5">
                                <span class="app-heading-chip inline-flex items-center gap-2 border-blue-200/70 bg-blue-50/90 text-blue-800">
                                    <iconify-icon icon="mdi:shield-account-outline" class="text-base"></iconify-icon>
                                    Acceso seguro al producto
                                </span>

                                <h1 class="font-['Fraunces'] text-4xl font-semibold leading-tight text-slate-950 xl:text-[3.7rem]">
                                    @if (request()->routeIs('login'))
                                        Entra a la plataforma que ordena la operacion de tu restaurante
                                    @elseif (request()->routeIs('register'))
                                        El alta de restaurantes se realiza desde administracion
                                    @elseif (request()->routeIs('password.request'))
                                        Recupera tu acceso y vuelve al producto
                                    @else
                                        Define una nueva contrasena y vuelve a operar
                                    @endif
                                </h1>
                                <p class="max-w-2xl text-base leading-7 text-slate-600">
                                    @if (request()->routeIs('login'))
                                        Accede al panel para publicar tu carta, coordinar pedidos, supervisar mesas y hacer crecer tu restaurante con una experiencia clara y profesional.
                                    @elseif (request()->routeIs('register'))
                                        Las nuevas cuentas de restaurantes se habilitan desde el panel del administrador para mantener controlada la operacion del sistema.
                                    @elseif (request()->routeIs('password.request'))
                                        Te enviaremos un enlace para restablecer tu contrasena y volver a la plataforma sin perder el ritmo de trabajo.
                                    @else
                                        Establece una nueva contrasena segura para seguir usando la plataforma con normalidad.
                                    @endif
                                </p>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-3">
                                <article class="auth-card rounded-[28px] border border-blue-100 bg-[linear-gradient(180deg,rgba(255,255,255,0.97),rgba(239,246,255,0.94))] px-5 py-5 shadow-sm">
                                    <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-2xl bg-[rgba(37,99,235,0.12)] text-[color:var(--app-brand-deep)] lg:mx-0">
                                        <iconify-icon icon="mdi:menu-open" class="text-[1.35rem]"></iconify-icon>
                                    </div>
                                    <p class="mt-3 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Producto</p>
                                    <p class="mt-2 text-sm leading-6 text-slate-700">Carta digital profesional para mostrar mejor el restaurante y vender sin friccion.</p>
                                </article>
                                <article class="auth-card rounded-[28px] border border-emerald-100 bg-[linear-gradient(180deg,rgba(255,255,255,0.97),rgba(236,253,245,0.94))] px-5 py-5 shadow-sm">
                                    <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-2xl bg-[rgba(15,118,110,0.12)] text-teal-700 lg:mx-0">
                                        <iconify-icon icon="mdi:silverware-fork-knife" class="text-[1.35rem]"></iconify-icon>
                                    </div>
                                    <p class="mt-3 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Operacion</p>
                                    <p class="mt-2 text-sm leading-6 text-slate-700">Pedidos, mesas y flujo interno para un servicio mas rapido y mas ordenado.</p>
                                </article>
                                <article class="auth-card rounded-[28px] border border-amber-100 bg-[linear-gradient(180deg,rgba(255,255,255,0.97),rgba(255,247,237,0.94))] px-5 py-5 shadow-sm">
                                    <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-2xl bg-[rgba(245,158,11,0.14)] text-amber-700 lg:mx-0">
                                        <iconify-icon icon="mdi:chart-line-variant" class="text-[1.35rem]"></iconify-icon>
                                    </div>
                                    <p class="mt-3 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Crecimiento</p>
                                    <p class="mt-2 text-sm leading-6 text-slate-700">Reportes, QR y multi-sucursal para acompanar el crecimiento del negocio.</p>
                                </article>
                            </div>
                        </div>
                    </section>

                    <section class="w-full">
                        <div class="mx-auto max-w-xl lg:max-w-md">
                            <div class="mb-6 flex justify-center lg:hidden">
                                <a href="/" class="auth-brand group flex min-w-0 items-center gap-4 rounded-[28px] px-2 py-2 transition sm:px-3">
                                    <div class="auth-float relative flex h-[5.25rem] w-[5.25rem] shrink-0 items-center justify-center rounded-[26px] bg-[linear-gradient(135deg,rgba(59,130,246,0.22),rgba(37,99,235,0.14),rgba(14,165,233,0.16))] shadow-sm ring-1 ring-white/70">
                                        <div class="absolute inset-2 rounded-[20px] bg-white/90"></div>
                                        <x-application-logo class="relative h-[4.6rem] w-auto object-contain text-[color:var(--app-brand-deep)] drop-shadow-[0_10px_20px_rgba(15,23,42,0.16)]" />
                                    </div>
                                    <div class="min-w-0 text-left">
                                        <div class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-500">
                                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-blue-50 text-blue-700">
                                                <iconify-icon icon="mdi:store-marker-outline" class="text-sm"></iconify-icon>
                                            </span>
                                            Restaurant OS
                                        </div>
                                        <p class="mt-1 bg-[linear-gradient(135deg,#1d4ed8,#2563eb,#0f766e)] bg-clip-text font-['Fraunces'] text-[1.9rem] font-semibold leading-none text-transparent">Cartify</p>
                                        <p class="mt-1 max-w-xl text-sm text-slate-500">Convierte visitas en pedidos y pedidos en una operacion mas rentable.</p>
                                    </div>
                                </a>
                            </div>

                            <div class="overflow-hidden rounded-[32px] border border-white/60 bg-[linear-gradient(180deg,rgba(255,255,255,0.92),rgba(239,246,255,0.88),rgba(236,253,245,0.72))] px-6 py-6 shadow-[0_24px_80px_rgba(37,99,235,0.08)] backdrop-blur-xl sm:px-8 sm:py-8">
                                {{ $slot }}
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>

        @livewireScripts
        @include('partials.toast-notifications')
    </body>
</html>
