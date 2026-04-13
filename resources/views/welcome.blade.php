<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Cartify') }}</title>
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700;fraunces:600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body id="top" class="bg-[linear-gradient(180deg,#edf4ff_0%,#f5fbff_30%,#eef8f3_100%)] font-sans antialiased text-stone-900">
        <div class="relative min-h-screen overflow-hidden">
            <div class="pointer-events-none absolute inset-0">
                <div class="absolute left-[-8rem] top-[-4rem] h-72 w-72 rounded-full bg-[rgba(59,130,246,0.20)] blur-3xl"></div>
                <div class="absolute right-[12%] top-[18%] h-56 w-56 rounded-full bg-[rgba(16,185,129,0.12)] blur-3xl"></div>
                <div class="absolute bottom-[-8rem] right-[-4rem] h-96 w-96 rounded-full bg-[rgba(30,64,175,0.12)] blur-3xl"></div>
                <div class="absolute bottom-[12%] left-[10%] h-44 w-44 rounded-full bg-[rgba(5,150,105,0.10)] blur-3xl"></div>
            </div>

            <div class="relative mx-auto flex min-h-screen w-full max-w-[1500px] flex-col px-4 pt-8 sm:px-6 lg:px-10 lg:pt-10 2xl:max-w-[1640px]">
                <header class="px-1 py-2 sm:px-2 sm:py-3">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <a href="/" class="welcome-header-brand group flex min-w-0 items-center gap-4 rounded-[28px] px-2 py-2 transition sm:px-3">
                            <div class="welcome-float relative flex h-[5.25rem] w-[5.25rem] shrink-0 items-center justify-center rounded-[26px] bg-[linear-gradient(135deg,rgba(59,130,246,0.22),rgba(37,99,235,0.14),rgba(14,165,233,0.16))] shadow-sm ring-1 ring-white/70">
                                <div class="absolute inset-2 rounded-[20px] bg-white/90"></div>
                                <x-application-logo class="relative h-[4.6rem] w-auto object-contain text-[color:var(--app-brand-deep)] drop-shadow-[0_10px_20px_rgba(15,23,42,0.16)]" />
                            </div>
                            <div class="welcome-header-brand-copy min-w-0">
                                <div class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-500">
                                    <span class="welcome-meta-icon bg-blue-50 text-blue-700">
                                        <iconify-icon icon="mdi:store-marker-outline" class="text-sm"></iconify-icon>
                                    </span>
                                    Restaurant OS
                                </div>
                                <p class="mt-1 bg-[linear-gradient(135deg,#1d4ed8,#2563eb,#0f766e)] bg-clip-text font-['Fraunces'] text-[1.9rem] font-semibold leading-none text-transparent">Cartify</p>
                                <p class="mt-1 max-w-xl text-sm text-slate-500">Convierte visitas en pedidos y pedidos en una operacion mas rentable.</p>
                            </div>
                        </a>

                        <div class="flex flex-col gap-3 lg:items-end">
                            <nav class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:justify-end">
                                @auth
                                    <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="app-primary-btn inline-flex items-center justify-center gap-2">
                                        <iconify-icon icon="mdi:view-dashboard-outline" class="text-lg"></iconify-icon>
                                        Ir al panel
                                    </a>
                                @else
                                    @if (Route::has('login'))
                                        <a href="{{ route('login') }}" class="app-muted-btn inline-flex items-center justify-center gap-2">
                                            <iconify-icon icon="mdi:login" class="text-lg"></iconify-icon>
                                            Iniciar sesion
                                        </a>
                                    @endif
                                @endauth
                            </nav>
                        </div>
                    </div>
                </header>

                <main class="flex flex-1 flex-col gap-8 py-8 pb-0 lg:gap-12 lg:pt-12 lg:pb-0">
                    <section class="grid gap-6 lg:grid-cols-[minmax(0,1.05fr)_minmax(320px,0.95fr)] lg:items-stretch">
                        <div class="welcome-hero-highlight welcome-surface-strong relative overflow-hidden rounded-[34px] px-6 py-7 sm:px-8 sm:py-8">
                            <div class="pointer-events-none absolute inset-x-0 top-0 h-40 bg-[radial-gradient(circle_at_top_left,rgba(59,130,246,0.18),transparent_58%)]"></div>
                            <div class="pointer-events-none absolute bottom-0 right-0 h-40 w-40 rounded-full bg-[radial-gradient(circle,rgba(16,185,129,0.14),transparent_70%)]"></div>
                            <div class="space-y-6 text-center lg:text-left">
                                <div class="flex flex-col items-center gap-3 lg:items-start">
                                    <span class="app-heading-chip inline-flex items-center gap-2 border-blue-200/70 bg-blue-50/90 text-blue-800">
                                        <iconify-icon icon="mdi:rocket-launch-outline" class="text-base"></iconify-icon>
                                        Vende, opera y escala desde una sola plataforma
                                    </span>
                                </div>
                                <h1 class="mx-auto max-w-4xl font-['Fraunces'] text-4xl font-semibold leading-tight text-slate-950 sm:text-5xl xl:text-[4rem] lg:mx-0">
                                    Haz que tu restaurante venda mejor desde el primer clic y opere con mas control en cada turno.
                                </h1>
                                <p class="mx-auto max-w-2xl text-base leading-8 text-slate-600 sm:text-lg lg:mx-0">
                                    Activa tu menu online, recibe pedidos por QR, organiza mesas y sigue el rendimiento del negocio desde una sola plataforma pensada para servicio real.
                                </p>

                                <div class="welcome-mobile-stack grid gap-3 text-left sm:grid-cols-2 lg:max-w-2xl">
                                    <div class="welcome-impact-stat welcome-card-stack rounded-[24px] border border-blue-100/80 bg-white/80 px-4 py-4 shadow-[0_18px_40px_rgba(37,99,235,0.08)] backdrop-blur-sm">
                                        <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-800"><span class="welcome-meta-icon bg-blue-100 text-blue-700"><iconify-icon icon="mdi:account-group-outline" class="text-sm"></iconify-icon></span>Flujo claro</p>
                                        <p class="mt-3 text-2xl font-semibold text-slate-950">3 equipos</p>
                                        <p class="mt-1 text-sm leading-6 text-slate-600">Todos trabajan con la misma informacion y el servicio se mueve con mas precision.</p>
                                    </div>
                                    <div class="welcome-impact-stat welcome-card-stack rounded-[24px] border border-emerald-100/80 bg-white/80 px-4 py-4 shadow-[0_18px_40px_rgba(5,150,105,0.08)] backdrop-blur-sm">
                                        <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.18em] text-emerald-800"><span class="welcome-meta-icon bg-emerald-100 text-emerald-700"><iconify-icon icon="mdi:qrcode-scan" class="text-sm"></iconify-icon></span>Pedido directo</p>
                                        <p class="mt-3 text-2xl font-semibold text-slate-950">QR + web</p>
                                        <p class="mt-1 text-sm leading-6 text-slate-600">Mas pedidos directos y menos tiempo perdido entre toma, cocina y entrega.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-8 space-y-5">
                                <div class="flex flex-wrap justify-center gap-3 lg:justify-start">
                                    @auth
                                        <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="app-primary-btn welcome-mobile-full inline-flex items-center gap-2 sm:w-auto">
                                            <iconify-icon icon="mdi:monitor-dashboard" class="text-lg"></iconify-icon>
                                            Entrar al panel
                                        </a>
                                    @else
                                        <a href="{{ route('login') }}" class="app-primary-btn welcome-mobile-full inline-flex items-center gap-2 sm:w-auto">
                                            <iconify-icon icon="mdi:account-key-outline" class="text-lg"></iconify-icon>
                                            Solicitar acceso e iniciar sesion
                                        </a>
                                    @endif
                                    <a href="/m/la-terraza-demo" class="app-muted-btn welcome-mobile-full inline-flex items-center gap-2 sm:w-auto">
                                        <iconify-icon icon="mdi:qrcode-scan" class="text-lg"></iconify-icon>
                                        Ver menu demo
                                    </a>
                                </div>

                                <div class="overflow-hidden rounded-full border border-white/80 bg-white/72 py-2 shadow-sm">
                                    <div class="welcome-marquee-track flex items-center gap-3 px-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-600">
                                        <span class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1 text-blue-800"><iconify-icon icon="mdi:menu" class="text-sm"></iconify-icon>menu digital</span>
                                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-emerald-800"><iconify-icon icon="mdi:table-furniture" class="text-sm"></iconify-icon>mesas activas</span>
                                        <span class="inline-flex items-center gap-2 rounded-full bg-cyan-50 px-3 py-1 text-cyan-800"><iconify-icon icon="mdi:stove" class="text-sm"></iconify-icon>panel de cocina</span>
                                        <span class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1 text-slate-700"><iconify-icon icon="mdi:file-chart-outline" class="text-sm"></iconify-icon>reportes claros</span>
                                        <span class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1 text-blue-800"><iconify-icon icon="mdi:source-branch" class="text-sm"></iconify-icon>multi-sucursal</span>
                                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-emerald-800"><iconify-icon icon="mdi:qrcode" class="text-sm"></iconify-icon>pedidos qr</span>
                                        <span class="inline-flex items-center gap-2 rounded-full bg-cyan-50 px-3 py-1 text-cyan-800"><iconify-icon icon="mdi:menu" class="text-sm"></iconify-icon>menu digital</span>
                                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-emerald-800"><iconify-icon icon="mdi:table-furniture" class="text-sm"></iconify-icon>mesas activas</span>
                                        <span class="inline-flex items-center gap-2 rounded-full bg-cyan-50 px-3 py-1 text-cyan-800"><iconify-icon icon="mdi:stove" class="text-sm"></iconify-icon>panel de cocina</span>
                                        <span class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1 text-slate-700"><iconify-icon icon="mdi:file-chart-outline" class="text-sm"></iconify-icon>reportes claros</span>
                                        <span class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1 text-blue-800"><iconify-icon icon="mdi:source-branch" class="text-sm"></iconify-icon>multi-sucursal</span>
                                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-emerald-800"><iconify-icon icon="mdi:qrcode" class="text-sm"></iconify-icon>pedidos qr</span>
                                    </div>
                                </div>

                                <div class="grid gap-3 text-left sm:grid-cols-2 xl:grid-cols-3">
                                    <div class="welcome-card-stack rounded-[26px] border border-blue-100 bg-[linear-gradient(180deg,rgba(255,255,255,0.97),rgba(239,246,255,0.94))] px-5 py-4 shadow-sm">
                                        <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-800"><span class="welcome-meta-icon bg-blue-100 text-blue-700"><iconify-icon icon="mdi:earth" class="text-sm"></iconify-icon></span>Enlace publico</p>
                                        <p class="mt-2 text-sm leading-6 text-slate-700">Publica tu carta en minutos y abre un canal de venta siempre disponible.</p>
                                    </div>
                                    <div class="welcome-card-stack rounded-[26px] border border-emerald-100 bg-[linear-gradient(180deg,rgba(255,255,255,0.97),rgba(236,253,245,0.94))] px-5 py-4 shadow-sm">
                                        <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.2em] text-emerald-800"><span class="welcome-meta-icon bg-emerald-100 text-emerald-700"><iconify-icon icon="mdi:hand-pointing-right" class="text-sm"></iconify-icon></span>Operacion guiada</p>
                                        <p class="mt-2 text-sm leading-6 text-slate-700">Conecta salon, cocina y atencion para servir mas rapido y con menos errores.</p>
                                    </div>
                                    <div class="welcome-card-stack rounded-[26px] border border-slate-200 bg-[linear-gradient(180deg,rgba(255,255,255,0.97),rgba(241,245,249,0.94))] px-5 py-4 shadow-sm sm:col-span-2 xl:col-span-1">
                                        <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.2em] text-slate-700"><span class="welcome-meta-icon bg-slate-100 text-slate-700"><iconify-icon icon="mdi:office-building-cog-outline" class="text-sm"></iconify-icon></span>Escala real</p>
                                        <p class="mt-2 text-sm leading-6 text-slate-700">Escala con QR, reportes y varias sedes sin perder visibilidad del negocio.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2 2xl:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)]">
                            <article data-welcome-carousel class="welcome-surface-strong rounded-[30px] px-5 py-5 sm:px-6 sm:py-6 xl:col-span-2">
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-800"><span class="welcome-meta-icon bg-blue-100 text-blue-700"><iconify-icon icon="mdi:pulse" class="text-sm"></iconify-icon></span>Pulso del servicio</p>
                                        <h2 class="mt-1 font-['Fraunces'] text-2xl font-semibold text-slate-950">Ve el restaurante como un flujo, no como una lista.</h2>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button type="button" data-carousel-prev class="flex h-10 w-10 items-center justify-center rounded-full border border-blue-100 bg-white/90 text-blue-800 shadow-sm transition hover:-translate-y-0.5 hover:bg-blue-50" aria-label="Anterior">
                                            <iconify-icon icon="mdi:chevron-left" class="text-xl" aria-hidden="true"></iconify-icon>
                                        </button>
                                        <button type="button" data-carousel-next class="flex h-10 w-10 items-center justify-center rounded-full border border-emerald-100 bg-white/90 text-emerald-800 shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-50" aria-label="Siguiente">
                                            <iconify-icon icon="mdi:chevron-right" class="text-xl" aria-hidden="true"></iconify-icon>
                                        </button>
                                    </div>
                                </div>
                                <div class="relative mt-5 min-h-[26rem] sm:min-h-[18rem] lg:min-h-[16rem] xl:min-h-[15rem] 2xl:min-h-[14rem]">
                                    <section data-carousel-slide class="welcome-carousel-slide is-active absolute inset-0">
                                        <div class="grid gap-3 sm:grid-cols-3">
                                            <div class="rounded-2xl border border-blue-100 bg-white/88 p-4">
                                                <div class="flex items-center gap-3">
                                                    <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-blue-50 text-blue-800">
                                                        <iconify-icon icon="mdi:table-chair" class="text-[1.35rem]"></iconify-icon>
                                                    </div>
                                                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-800">Mesa</p>
                                                </div>
                                                <p class="mt-2 text-lg font-semibold text-slate-950">12 activas</p>
                                                <p class="mt-1 text-sm text-slate-600">Cada mesa refleja el estado real del servicio al instante.</p>
                                            </div>
                                            <div class="rounded-2xl border border-emerald-100 bg-white/88 p-4">
                                                <div class="flex items-center gap-3">
                                                    <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-800">
                                                        <iconify-icon icon="mdi:chef-hat" class="text-[1.35rem]"></iconify-icon>
                                                    </div>
                                                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-800">Cocina</p>
                                                </div>
                                                <p class="mt-2 text-lg font-semibold text-slate-950">5 ordenes</p>
                                                <p class="mt-1 text-sm text-slate-600">La cocina recibe prioridades claras para acelerar la salida.</p>
                                            </div>
                                            <div class="rounded-2xl border border-slate-200 bg-white/88 p-4">
                                                <div class="flex items-center gap-3">
                                                    <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-slate-100 text-slate-700">
                                                        <iconify-icon icon="mdi:cash-register" class="text-[1.35rem]"></iconify-icon>
                                                    </div>
                                                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-700">Turno</p>
                                                </div>
                                                <p class="mt-2 text-lg font-semibold text-slate-950">S/ 2,480</p>
                                                <p class="mt-1 text-sm text-slate-600">Consulta ingresos del turno sin salir del flujo operativo.</p>
                                            </div>
                                        </div>
                                    </section>

                                    <section data-carousel-slide class="welcome-carousel-slide absolute inset-0" aria-hidden="true">
                                        <div class="grid gap-3 sm:grid-cols-[1.15fr_0.85fr]">
                                            <div class="rounded-[26px] border border-blue-100 bg-white/90 p-5">
                                                <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-800"><span class="welcome-meta-icon bg-blue-100 text-blue-700"><iconify-icon icon="mdi:timeline-check-outline" class="text-sm"></iconify-icon></span>Recorrido del pedido</p>
                                                <div class="mt-4 space-y-3">
                                                    <div class="flex items-center justify-between rounded-2xl bg-blue-50 px-4 py-3 text-sm font-medium text-blue-900">
                                                        <span class="inline-flex items-center gap-2"><iconify-icon icon="mdi:tray-arrow-down" class="text-base"></iconify-icon>Pedido recibido</span>
                                                        <span>Mesa 4</span>
                                                    </div>
                                                    <div class="flex items-center justify-between rounded-2xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                                                        <span class="inline-flex items-center gap-2"><iconify-icon icon="mdi:pot-steam-outline" class="text-base"></iconify-icon>Preparando</span>
                                                        <span>08 min</span>
                                                    </div>
                                                    <div class="flex items-center justify-between rounded-2xl bg-slate-100 px-4 py-3 text-sm font-medium text-slate-800">
                                                        <span class="inline-flex items-center gap-2"><iconify-icon icon="mdi:truck-fast-outline" class="text-base"></iconify-icon>Listo para entregar</span>
                                                        <span>2 platos</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="rounded-[26px] border border-emerald-100 bg-[linear-gradient(180deg,rgba(255,255,255,0.96),rgba(236,253,245,0.92))] p-5">
                                                <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.2em] text-emerald-800"><span class="welcome-meta-icon bg-emerald-100 text-emerald-700"><iconify-icon icon="mdi:table-chair" class="text-sm"></iconify-icon></span>Capacidad del salon</p>
                                                <p class="mt-4 text-3xl font-semibold text-slate-950">86%</p>
                                                <p class="mt-2 text-sm leading-6 text-slate-600">Detecta capacidad y ritmo de servicio en segundos para actuar a tiempo.</p>
                                            </div>
                                        </div>
                                    </section>

                                    <section data-carousel-slide class="welcome-carousel-slide absolute inset-0" aria-hidden="true">
                                        <div class="grid gap-3 sm:grid-cols-2">
                                            <div class="rounded-[26px] border border-cyan-100 bg-[linear-gradient(180deg,rgba(255,255,255,0.96),rgba(236,254,255,0.92))] p-5">
                                                <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.2em] text-cyan-800"><span class="welcome-meta-icon bg-cyan-100 text-cyan-700"><iconify-icon icon="mdi:star-four-points-circle-outline" class="text-sm"></iconify-icon></span>Carta que convierte</p>
                                                <h3 class="mt-3 text-xl font-semibold text-slate-950">Haz que pedir sea tan facil como escanear y elegir.</h3>
                                                <p class="mt-3 text-sm leading-6 text-slate-600">El cliente pide mas rapido y el equipo recibe ordenes mejor estructuradas desde el primer momento.</p>
                                            </div>
                                            <div class="rounded-[26px] border border-blue-100 bg-white/90 p-5">
                                                <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-800"><span class="welcome-meta-icon bg-blue-100 text-blue-700"><iconify-icon icon="mdi:gauge" class="text-sm"></iconify-icon></span>Indicadores del dia</p>
                                                <div class="mt-4 space-y-3">
                                                    <div>
                                                        <div class="mb-1 flex items-center justify-between text-sm text-slate-600">
                                                            <span class="inline-flex items-center gap-2"><iconify-icon icon="mdi:room-service-outline" class="text-base text-blue-700"></iconify-icon>Servicio</span>
                                                            <span>92%</span>
                                                        </div>
                                                        <div class="h-2 rounded-full bg-slate-100"><div class="h-2 w-[92%] rounded-full bg-blue-600"></div></div>
                                                    </div>
                                                    <div>
                                                        <div class="mb-1 flex items-center justify-between text-sm text-slate-600">
                                                            <span class="inline-flex items-center gap-2"><iconify-icon icon="mdi:chef-hat" class="text-base text-emerald-700"></iconify-icon>Cocina</span>
                                                            <span>78%</span>
                                                        </div>
                                                        <div class="h-2 rounded-full bg-slate-100"><div class="h-2 w-[78%] rounded-full bg-emerald-600"></div></div>
                                                    </div>
                                                    <div>
                                                        <div class="mb-1 flex items-center justify-between text-sm text-slate-600">
                                                            <span class="inline-flex items-center gap-2"><iconify-icon icon="mdi:rotate-right" class="text-base text-cyan-700"></iconify-icon>Rotacion</span>
                                                            <span>81%</span>
                                                        </div>
                                                        <div class="h-2 rounded-full bg-slate-100"><div class="h-2 w-[81%] rounded-full bg-cyan-600"></div></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </section>
                                </div>

                                <div class="mt-4 flex items-center justify-center gap-2 lg:justify-start">
                                    <button type="button" data-carousel-dot class="h-2.5 w-8 rounded-full bg-blue-700" aria-label="Ir a slide 1"></button>
                                    <button type="button" data-carousel-dot class="h-2.5 w-2.5 rounded-full bg-blue-200" aria-label="Ir a slide 2"></button>
                                    <button type="button" data-carousel-dot class="h-2.5 w-2.5 rounded-full bg-blue-200" aria-label="Ir a slide 3"></button>
                                </div>
                            </article>

                            <article class="welcome-card-stack rounded-[30px] bg-[linear-gradient(155deg,#0f172a_0%,#1d4ed8_58%,#0f766e_100%)] px-5 py-6 text-white shadow-[0_24px_70px_rgba(30,64,175,0.28)] sm:px-6 xl:col-span-2">
                                <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-100"><span class="welcome-meta-icon bg-white/12 text-white"><iconify-icon icon="mdi:flash-outline" class="text-sm"></iconify-icon></span>Vista rapida</p>
                                <div class="mt-3 space-y-5">
                                    <div class="max-w-3xl">
                                        <h3 class="font-['Fraunces'] text-2xl font-semibold">Desde captar pedidos hasta coordinar todo el turno</h3>
                                        <p class="mt-4 text-sm leading-7 text-slate-100/90">Cartify conecta captacion, operacion y crecimiento bajo una misma logica para que el restaurante venda mejor, trabaje con mas orden y escale sin sumar friccion.</p>
                                    </div>

                                    <div class="grid gap-3 lg:grid-cols-3">
                                        <div class="rounded-2xl border border-white/10 bg-white/8 p-4">
                                            <p class="welcome-meta-line text-xs font-semibold uppercase tracking-[0.18em] text-slate-300"><span class="welcome-meta-icon h-8 w-8 bg-white/12 text-white"><iconify-icon icon="mdi:cash-multiple" class="text-sm"></iconify-icon></span>Vender</p>
                                            <h4 class="mt-3 text-lg font-semibold text-white">Haz visible la carta</h4>
                                            <p class="mt-2 text-sm leading-6 text-slate-100">Pon tu menu a vender desde redes, WhatsApp y cualquier enlace compartido sin depender de varios canales dispersos.</p>
                                        </div>

                                        <div class="rounded-2xl border border-white/10 bg-white/8 p-4">
                                            <p class="welcome-meta-line text-xs font-semibold uppercase tracking-[0.18em] text-slate-300"><span class="welcome-meta-icon h-8 w-8 bg-white/12 text-white"><iconify-icon icon="mdi:silverware-variant" class="text-sm"></iconify-icon></span>Operar</p>
                                            <h4 class="mt-3 text-lg font-semibold text-white">Ordena el turno</h4>
                                            <p class="mt-2 text-sm leading-6 text-slate-100">Coordina mesas, pedidos y tiempos del equipo en una sola vista para reducir errores y acelerar el servicio.</p>
                                        </div>

                                        <div class="rounded-2xl border border-white/10 bg-white/8 p-4">
                                            <p class="welcome-meta-line text-xs font-semibold uppercase tracking-[0.18em] text-slate-300"><span class="welcome-meta-icon h-8 w-8 bg-white/12 text-white"><iconify-icon icon="mdi:chart-timeline-variant" class="text-sm"></iconify-icon></span>Escalar</p>
                                            <h4 class="mt-3 text-lg font-semibold text-white">Crece sin rehacer</h4>
                                            <p class="mt-2 text-sm leading-6 text-slate-100">Activa QR, reportes y control multi-sede dentro de la misma cuenta para acompañar el crecimiento con una base estable.</p>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </section>

                    <section id="crecimiento">
                        <article class="rounded-[34px] bg-[linear-gradient(145deg,rgba(219,234,254,0.72),rgba(236,253,245,0.62),rgba(207,250,254,0.46))] px-5 py-6 shadow-[0_18px_55px_rgba(30,64,175,0.06)] sm:px-6 sm:py-7">
                            <div class="max-w-3xl text-center lg:text-left">
                                <span class="app-heading-chip inline-flex items-center gap-2 border-blue-200/70 bg-blue-50/90 text-blue-800"><iconify-icon icon="mdi:map-marker-path" class="text-base"></iconify-icon>Ruta de crecimiento</span>
                                <h2 class="mt-3 font-['Fraunces'] text-3xl font-semibold text-slate-950">Un camino claro para vender, ordenar y escalar</h2>
                                <p class="mt-3 text-sm leading-7 text-slate-600">Empieza con presencia digital, suma operacion diaria y activa herramientas mas potentes a medida que el restaurante crece.</p>
                            </div>

                            <div class="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                                <article class="welcome-card-stack rounded-[28px] border border-blue-200 bg-[linear-gradient(180deg,rgba(255,255,255,0.94),rgba(219,234,254,0.72))] px-5 py-5 shadow-sm">
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-800">Core</p>
                                    <div class="mt-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-100 text-blue-700">
                                        <iconify-icon icon="mdi:storefront-outline" class="text-[1.45rem]"></iconify-icon>
                                    </div>
                                    <h3 class="mt-4 text-lg font-semibold text-slate-950">Presencia que vende</h3>
                                    <p class="mt-2 text-sm leading-6 text-slate-700">Publica tu menu y empieza a captar pedidos con una carta lista para compartirse.</p>
                                </article>

                                <article class="welcome-card-stack rounded-[28px] border border-cyan-200 bg-[linear-gradient(180deg,rgba(255,255,255,0.94),rgba(207,250,254,0.72))] px-5 py-5 shadow-sm">
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-cyan-800">Basic</p>
                                    <div class="mt-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-cyan-100 text-cyan-700">
                                        <iconify-icon icon="mdi:clipboard-check-outline" class="text-[1.45rem]"></iconify-icon>
                                    </div>
                                    <h3 class="mt-4 text-lg font-semibold text-slate-950">Operacion visible</h3>
                                    <p class="mt-2 text-sm leading-6 text-slate-700">Organiza mesas, pedidos y tiempos del equipo en una sola vista diaria.</p>
                                </article>

                                <article class="welcome-card-stack rounded-[28px] border border-emerald-200 bg-[linear-gradient(180deg,rgba(255,255,255,0.94),rgba(220,252,231,0.78))] px-5 py-5 shadow-sm">
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-emerald-800">Professional</p>
                                    <div class="mt-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                                        <iconify-icon icon="mdi:qrcode-scan" class="text-[1.45rem]"></iconify-icon>
                                    </div>
                                    <h3 class="mt-4 text-lg font-semibold text-slate-950">Mas autonomia</h3>
                                    <p class="mt-2 text-sm leading-6 text-slate-700">Activa QR, pedidos directos y reportes para acelerar el servicio con mas control.</p>
                                </article>

                                <article class="welcome-card-stack rounded-[28px] border border-indigo-200 bg-[linear-gradient(180deg,rgba(255,255,255,0.94),rgba(224,231,255,0.7))] px-5 py-5 shadow-sm">
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-700">Complete</p>
                                    <div class="mt-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-100 text-indigo-700">
                                        <iconify-icon icon="mdi:office-building-marker-outline" class="text-[1.45rem]"></iconify-icon>
                                    </div>
                                    <h3 class="mt-4 text-lg font-semibold text-slate-950">Escala sin cambiar</h3>
                                    <p class="mt-2 text-sm leading-6 text-slate-700">Gestiona varias sedes desde la misma cuenta y conserva una operacion consistente.</p>
                                </article>
                            </div>
                        </article>
                    </section>

                    <section id="resultados">
                        <article class="rounded-[34px] bg-[linear-gradient(145deg,rgba(236,253,245,0.56),rgba(239,246,255,0.44),rgba(207,250,254,0.34))] px-3 py-3 shadow-[0_18px_55px_rgba(30,64,175,0.05)] sm:px-4 sm:py-4">
                            <div class="grid gap-6 lg:grid-cols-[minmax(0,1.02fr)_minmax(320px,0.98fr)] lg:items-start">
                                <div class="space-y-4 text-center lg:text-left">
                                    <span class="app-heading-chip inline-flex items-center gap-2 border-emerald-200/80 bg-emerald-50/90 text-emerald-800"><iconify-icon icon="mdi:trending-up" class="text-base"></iconify-icon>Resultados que se sienten</span>
                                    <h2 class="font-['Fraunces'] text-3xl font-semibold text-slate-950">Mas pedidos cuando la carta vende mejor. Mas control cuando el turno exige velocidad.</h2>
                                    <p class="max-w-2xl text-sm leading-7 text-slate-600 lg:max-w-none">Cartify reune lo comercial y lo operativo en la misma plataforma: una experiencia mas atractiva para el cliente y una lectura mas clara para el equipo y la administracion.</p>

                                    <div class="grid gap-3 sm:grid-cols-3">
                                        <div class="welcome-card-stack rounded-[26px] border border-blue-200 bg-[linear-gradient(180deg,rgba(255,255,255,0.97),rgba(219,234,254,0.78))] px-5 py-5 shadow-sm">
                                            <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-800"><span class="welcome-meta-icon bg-blue-100 text-blue-700"><iconify-icon icon="mdi:cash-plus" class="text-sm"></iconify-icon></span>Mas conversion</p>
                                            <p class="mt-3 text-sm leading-6 text-slate-700">Tu menu digital trabaja como canal de venta, no solo como catalogo.</p>
                                        </div>
                                        <div class="welcome-card-stack rounded-[26px] border border-emerald-200 bg-[linear-gradient(180deg,rgba(255,255,255,0.97),rgba(220,252,231,0.78))] px-5 py-5 shadow-sm">
                                            <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.18em] text-emerald-800"><span class="welcome-meta-icon bg-emerald-100 text-emerald-700"><iconify-icon icon="mdi:timer-cog-outline" class="text-sm"></iconify-icon></span>Mas velocidad</p>
                                            <p class="mt-3 text-sm leading-6 text-slate-700">Pedidos, estados y tiempos mejor organizados para servir sin cuellos de botella.</p>
                                        </div>
                                        <div class="welcome-card-stack rounded-[26px] border border-cyan-200 bg-[linear-gradient(180deg,rgba(255,255,255,0.97),rgba(207,250,254,0.78))] px-5 py-5 shadow-sm sm:col-span-3 lg:col-span-1">
                                            <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.18em] text-cyan-800"><span class="welcome-meta-icon bg-cyan-100 text-cyan-700"><iconify-icon icon="mdi:account-tie-voice-outline" class="text-sm"></iconify-icon></span>Mas control</p>
                                            <p class="mt-3 text-sm leading-6 text-slate-700">Ingresos, capacidad y ritmo del servicio visibles desde un solo panel.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                                    <div class="welcome-card-stack rounded-[28px] border border-slate-200 bg-white/92 px-5 py-5 shadow-sm">
                                        <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-800"><span class="welcome-meta-icon bg-blue-100 text-blue-700"><iconify-icon icon="mdi:view-grid-plus-outline" class="text-sm"></iconify-icon></span>Impacto en el negocio</p>
                                        <div class="mt-4 grid grid-cols-2 gap-3">
                                            <div class="rounded-2xl border border-blue-100 bg-blue-50/60 p-4">
                                                <p class="text-2xl font-semibold text-slate-950">24/7</p>
                                                <p class="mt-1 text-xs uppercase tracking-[0.16em] text-slate-500">canal abierto</p>
                                            </div>
                                            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4">
                                                <p class="text-2xl font-semibold text-slate-950">QR</p>
                                                <p class="mt-1 text-xs uppercase tracking-[0.16em] text-slate-500">pedido directo</p>
                                            </div>
                                            <div class="rounded-2xl border border-cyan-100 bg-cyan-50/60 p-4">
                                                <p class="text-2xl font-semibold text-slate-950">Live</p>
                                                <p class="mt-1 text-xs uppercase tracking-[0.16em] text-slate-500">servicio visible</p>
                                            </div>
                                            <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-4">
                                                <p class="text-2xl font-semibold text-slate-950">+Sedes</p>
                                                <p class="mt-1 text-xs uppercase tracking-[0.16em] text-slate-500">misma cuenta</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="welcome-card-stack rounded-[28px] border border-blue-100 bg-[linear-gradient(145deg,rgba(37,99,235,0.08),rgba(16,185,129,0.08),rgba(255,255,255,0.86))] px-5 py-5 shadow-sm sm:col-span-2 lg:col-span-1 xl:col-span-1">
                                        <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-800"><span class="welcome-meta-icon bg-blue-100 text-blue-700"><iconify-icon icon="mdi:bullhorn-outline" class="text-sm"></iconify-icon></span>Promesa comercial</p>
                                        <h3 class="mt-3 text-xl font-semibold text-slate-950">Una plataforma para vender mas, ordenar mejor y crecer con una imagen profesional.</h3>
                                        <p class="mt-3 text-sm leading-6 text-slate-700">Todo el bloque vuelve a hablar el mismo idioma visual del resto de la pagina: superficies claras, tarjetas consistentes y contenido directo para negocio.</p>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </section>

                    @if (app()->isLocal())
                        @php
                            $demoAccounts = [
                                ['label' => 'Admin', 'email' => 'admin@menu-saas.test', 'accent' => 'bg-slate-100 text-slate-700', 'icon' => 'mdi:shield-crown-outline'],
                                ['label' => 'Core', 'email' => 'core@menu-saas.test', 'accent' => 'bg-blue-50 text-blue-700', 'icon' => 'mdi:earth-arrow-right'],
                                ['label' => 'Basic', 'email' => 'basic@menu-saas.test', 'accent' => 'bg-cyan-50 text-cyan-700', 'icon' => 'mdi:clipboard-check-outline'],
                                ['label' => 'Professional', 'email' => 'professional@menu-saas.test', 'accent' => 'bg-slate-100 text-slate-700', 'icon' => 'mdi:qrcode-scan'],
                                ['label' => 'Complete', 'email' => 'demo@menu-saas.test', 'accent' => 'bg-blue-100 text-blue-800', 'icon' => 'mdi:office-building-marker-outline'],
                            ];
                        @endphp

                        <section id="demo-local" class="welcome-surface-strong rounded-[34px] px-6 py-6 sm:px-7 sm:py-7">
                            <div class="grid gap-6 lg:grid-cols-[minmax(0,0.92fr)_minmax(0,1.08fr)] lg:items-end">
                                <div class="space-y-3 text-center lg:text-left">
                                    <span class="app-heading-chip inline-flex items-center gap-2 border-blue-200/70 bg-blue-50/90 text-blue-800"><iconify-icon icon="mdi:laptop-account" class="text-base"></iconify-icon>Demo local</span>
                                    <h2 class="font-['Fraunces'] text-3xl font-semibold text-slate-950">Cuentas reales para probar cada nivel sin preparar nada mas</h2>
                                    <p class="text-sm leading-7 text-slate-600">Prueba cada plan al instante y descubre como cambia la experiencia cuando el restaurante necesita mas alcance, control o expansion.</p>
                                </div>

                                <div class="flex flex-wrap justify-center gap-3 lg:justify-end">
                                    @auth
                                        <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="app-primary-btn inline-flex w-full items-center justify-center gap-2 sm:w-auto"><iconify-icon icon="mdi:monitor-dashboard" class="text-lg"></iconify-icon>Abrir panel</a>
                                    @else
                                        <a href="{{ route('login') }}" class="app-primary-btn inline-flex w-full items-center justify-center gap-2 sm:w-auto"><iconify-icon icon="mdi:login-variant" class="text-lg"></iconify-icon>Ir al acceso</a>
                                    @endif
                                    <a href="/m/la-terraza-demo" class="app-muted-btn inline-flex w-full items-center justify-center gap-2 sm:w-auto"><iconify-icon icon="mdi:cellphone-link" class="text-lg"></iconify-icon>Ver menu publico demo</a>
                                </div>
                            </div>

                            <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                                @foreach ($demoAccounts as $account)
                                    <div class="welcome-card-stack rounded-[26px] border border-white/70 bg-white/90 px-4 py-4 shadow-sm">
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold {{ $account['accent'] }}"><iconify-icon icon="{{ $account['icon'] }}" class="text-sm"></iconify-icon>{{ $account['label'] }}</span>
                                            <span class="welcome-meta-line text-[11px] font-medium uppercase tracking-[0.18em] text-slate-400"><iconify-icon icon="mdi:test-tube" class="text-sm"></iconify-icon>Demo</span>
                                        </div>
                                        <p class="mt-4 inline-flex items-center gap-2 text-sm font-medium text-slate-900"><iconify-icon icon="mdi:email-outline" class="text-base text-blue-700"></iconify-icon>{{ $account['email'] }}</p>
                                        <p class="mt-1 inline-flex items-center gap-2 text-xs text-slate-500"><iconify-icon icon="mdi:key-outline" class="text-sm text-emerald-700"></iconify-icon>Password comun: password</p>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    <section id="acceso" class="rounded-[34px] border border-white/70 bg-[linear-gradient(145deg,rgba(15,23,42,0.96),rgba(29,78,216,0.96),rgba(15,118,110,0.96))] px-6 py-7 text-white shadow-[0_30px_90px_rgba(30,64,175,0.26)] sm:px-7 sm:py-8">
                        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(320px,0.92fr)] lg:items-center">
                            <div class="space-y-4 text-center lg:text-left">
                                <p class="welcome-meta-line justify-center text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-100 lg:justify-start"><span class="welcome-meta-icon bg-white/12 text-white"><iconify-icon icon="mdi:party-popper" class="text-sm"></iconify-icon></span>Cierre de portada</p>
                                <h2 class="font-['Fraunces'] text-3xl font-semibold leading-tight text-white sm:text-[2.5rem]">Todo lo que tu restaurante necesita para vender mejor y operar con mas confianza.</h2>
                                <p class="max-w-2xl text-sm leading-7 text-blue-50/90 lg:max-w-none">Desde la carta online hasta el control del turno y la gestion multi-sede, Cartify te ayuda a crecer con una experiencia profesional de punta a punta.</p>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="rounded-[26px] bg-white/10 px-5 py-5 backdrop-blur-sm">
                                    <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-200"><span class="welcome-meta-icon bg-white/12 text-white"><iconify-icon icon="mdi:gesture-tap-button" class="text-sm"></iconify-icon></span>Acceso rapido</p>
                                    <p class="mt-3 text-sm leading-6 text-slate-100">Activa una prueba inmediata desde el panel o explora el menu demo sin friccion.</p>
                                </div>
                                <div class="rounded-[26px] bg-white/10 px-5 py-5 backdrop-blur-sm">
                                    <p class="welcome-meta-line text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-200"><span class="welcome-meta-icon bg-white/12 text-white"><iconify-icon icon="mdi:devices" class="text-sm"></iconify-icon></span>Listo en movil</p>
                                    <p class="mt-3 text-sm leading-6 text-slate-100">La experiencia mantiene claridad, ritmo visual y conversion tambien en movil.</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <footer class="relative left-1/2 mt-auto w-screen -translate-x-1/2 border-t border-blue-200/16 bg-[linear-gradient(180deg,rgba(27,76,185,0.96)_0%,rgba(29,78,216,0.97)_46%,rgba(26,68,184,0.99)_68%,rgba(20,53,145,1)_100%)] py-8 shadow-[0_-18px_48px_rgba(23,60,158,0.24)] sm:py-9">
                        <div class="mx-auto w-full max-w-[1500px] px-6 sm:px-8 lg:px-10 2xl:max-w-[1640px]">
                            <div class="grid gap-8 lg:grid-cols-[minmax(0,1.2fr)_minmax(280px,0.8fr)] lg:items-start">
                                <div class="grid gap-8 sm:grid-cols-2">
                                    <div class="space-y-4">
                                        <div>
                                            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white">Plataforma</p>
                                            <h3 class="mt-2 font-['Fraunces'] text-2xl font-semibold text-white">Gestion y crecimiento</h3>
                                        </div>
                                        <nav class="space-y-3 text-sm text-white">
                                            <a href="#crecimiento" class="block transition duration-200 hover:text-white">Ruta de crecimiento</a>
                                            <a href="#resultados" class="block transition duration-200 hover:text-white">Resultados que se sienten</a>
                                            <a href="#demo-local" class="block transition duration-200 hover:text-white">Demo local</a>
                                            <a href="{{ route('public.menu', ['restaurant' => 'la-terraza-demo']) }}" class="block transition duration-200 hover:text-white">Menu demo publico</a>
                                        </nav>
                                    </div>

                                    <div class="space-y-4">
                                        <div>
                                            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white">Acceso</p>
                                            <h3 class="mt-2 font-['Fraunces'] text-2xl font-semibold text-white">Entradas y soporte</h3>
                                        </div>
                                        <nav class="space-y-3 text-sm text-white">
                                            <a href="#top" class="block transition duration-200 hover:text-white">Volver al inicio</a>
                                            @auth
                                                <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="block transition duration-200 hover:text-white">Ir al panel</a>
                                            @else
                                                <a href="{{ route('login') }}" class="block transition duration-200 hover:text-white">Iniciar sesion</a>
                                            @endauth
                                            <a href="mailto:soporte@menu-saas.test" class="block transition duration-200 hover:text-white">soporte@menu-saas.test</a>
                                            <a href="tel:+18005551234" class="block transition duration-200 hover:text-white">+1 800 555 1234</a>
                                        </nav>
                                    </div>
                                </div>

                                <div class="space-y-5 lg:pl-6">
                                    <div>
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white">Redes sociales</p>
                                        <h3 class="mt-2 font-['Fraunces'] text-2xl font-semibold text-white">Sigue la marca</h3>
                                        <p class="mt-3 max-w-sm text-sm leading-7 text-white">Un bloque lateral limpio y visible para mantener presencia de marca sin recargar el cierre.</p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-3">
                                        <a href="https://www.instagram.com/" target="_blank" rel="noreferrer" aria-label="Instagram" class="inline-flex h-12 w-12 items-center justify-center rounded-full border border-white/18 bg-white/10 text-white transition duration-300 hover:-translate-y-1 hover:border-pink-300/85 hover:bg-pink-500/28 hover:text-pink-50 hover:shadow-[0_18px_32px_rgba(236,72,153,0.28)]">
                                            <iconify-icon icon="mdi:instagram" class="text-xl"></iconify-icon>
                                        </a>
                                        <a href="https://www.facebook.com/" target="_blank" rel="noreferrer" aria-label="Facebook" class="inline-flex h-12 w-12 items-center justify-center rounded-full border border-white/18 bg-white/10 text-white transition duration-300 hover:-translate-y-1 hover:border-blue-200/85 hover:bg-blue-950/28 hover:text-blue-50 hover:shadow-[0_18px_32px_rgba(37,99,235,0.28)]">
                                            <iconify-icon icon="mdi:facebook" class="text-xl"></iconify-icon>
                                        </a>
                                        <a href="https://www.linkedin.com/" target="_blank" rel="noreferrer" aria-label="LinkedIn" class="inline-flex h-12 w-12 items-center justify-center rounded-full border border-white/18 bg-white/10 text-white transition duration-300 hover:-translate-y-1 hover:border-sky-200/85 hover:bg-sky-500/28 hover:text-sky-50 hover:shadow-[0_18px_32px_rgba(14,165,233,0.28)]">
                                            <iconify-icon icon="mdi:linkedin" class="text-xl"></iconify-icon>
                                        </a>
                                        <a href="https://www.youtube.com/" target="_blank" rel="noreferrer" aria-label="YouTube" class="inline-flex h-12 w-12 items-center justify-center rounded-full border border-white/18 bg-white/10 text-white transition duration-300 hover:-translate-y-1 hover:border-rose-200/85 hover:bg-rose-500/28 hover:text-rose-50 hover:shadow-[0_18px_32px_rgba(244,63,94,0.28)]">
                                            <iconify-icon icon="mdi:youtube" class="text-xl"></iconify-icon>
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-8 flex flex-col gap-4 border-t border-white/12 pt-5 lg:flex-row lg:items-center lg:justify-between">
                                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-white">
                                    <a href="#" class="transition duration-200 hover:text-white">Privacidad</a>
                                    <a href="#" class="transition duration-200 hover:text-white">Terminos</a>
                                    <a href="#" class="transition duration-200 hover:text-white">Cookies</a>
                                </div>
                                <p class="text-sm text-white">&copy; {{ now()->year }} Cartify. Todos los derechos reservados.</p>
                            </div>
                        </div>
                    </footer>
                </main>
            </div>
        </div>
    </body>
</html>
