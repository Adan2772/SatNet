<!doctype html>
<html lang="es" class="h-full bg-paper">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Panel' }} — {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/app-icon-192.png') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <meta name="theme-color" content="#081a34">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-ink antialiased">
    @php
        $links = [
            ['route' => 'dashboard', 'label' => 'Inicio', 'icon' => 'home', 'barra' => true],
            ['route' => 'clientes.index', 'label' => 'Clientes', 'icon' => 'users', 'barra' => true, 'activa' => 'clientes.*'],
            ['route' => 'cobrar', 'label' => 'Cobrar', 'icon' => 'cash', 'barra' => true, 'activa' => 'cobrar*', 'centro' => true],
            ['route' => 'calendario', 'label' => 'Calendario', 'icon' => 'calendar', 'barra' => true],
            ['route' => 'avisos.index', 'label' => 'Avisar por WhatsApp', 'icon' => 'whatsapp', 'barra' => false],
            ['route' => 'reportes.pagos', 'label' => 'Reportes', 'icon' => 'chart', 'barra' => false, 'activa' => 'reportes.*'],
            ['route' => 'planes.index', 'label' => 'Ofertas', 'icon' => 'wifi', 'barra' => false, 'activa' => 'planes.*'],
            ['route' => 'usuarios.index', 'label' => 'Usuarios', 'icon' => 'user-cog', 'barra' => false, 'activa' => 'usuarios.*'],
            ['route' => 'negocio.edit', 'label' => 'Datos de mi negocio', 'icon' => 'store', 'barra' => false, 'activa' => 'negocio.*'],
        ];
        $esActiva = fn (array $link) => request()->routeIs($link['activa'] ?? $link['route']);
        $enMas = collect($links)->where('barra', false)->contains(fn ($link) => $esActiva($link));
    @endphp

    <div class="min-h-full lg:grid lg:grid-cols-[240px_1fr]">
        {{-- Barra superior (solo celular) --}}
        <header class="sticky top-0 z-20 flex items-center gap-3 bg-brand-800 px-4 py-3 shadow-md lg:hidden">
            <img src="{{ asset('images/app-icon-192.png') }}" alt="" class="h-10 w-10">
            <span class="font-display text-xl font-bold text-white">{{ $title ?? config('app.name') }}</span>
        </header>

        <div data-menu-backdrop class="fixed inset-0 z-30 hidden bg-black/50 lg:hidden"></div>

        {{-- Menú lateral: fijo en computadora; en celular es un cajón que abre el botón "Más" --}}
        <aside id="mobile-nav"
               class="fixed inset-y-0 left-0 z-40 flex w-80 max-w-[85vw] -translate-x-full flex-col overflow-y-auto bg-brand-800 transition-transform duration-200 ease-in-out lg:static lg:z-auto lg:w-auto lg:max-w-none lg:translate-x-0 lg:min-h-full lg:border-r lg:border-white/10">
            <div class="flex items-center justify-between px-5 py-4">
                <img src="{{ asset('images/satnet-app.png') }}" alt="SATNET" class="h-20 w-20">
                <button type="button" data-menu-close aria-label="Cerrar menú" class="rounded-xl p-2 text-white/80 hover:bg-white/10 lg:hidden">
                    <x-icon name="x" class="h-7 w-7" />
                </button>
            </div>
            <nav class="flex flex-col gap-1.5 px-3 pb-3 text-base font-semibold lg:pb-5">
                @foreach ($links as $link)
                    <a href="{{ route($link['route']) }}"
                       class="flex items-center gap-3 rounded-xl px-4 py-3 transition {{ $esActiva($link) ? 'bg-accent text-white shadow-lg shadow-black/20' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                        <x-icon :name="$link['icon']" class="h-6 w-6" />
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </nav>
            @auth
                <form method="POST" action="{{ route('logout') }}" class="mt-auto border-t border-white/10 px-3 py-3">
                    @csrf
                    <button class="flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-base font-semibold text-white/80 hover:bg-white/10 hover:text-white">
                        <x-icon name="logout" class="h-6 w-6" />
                        <span>
                            Salir
                            <span class="block text-sm font-normal text-white/60">{{ auth()->user()->name }}</span>
                        </span>
                    </button>
                </form>
            @endauth
        </aside>

        {{-- Barra de botones inferior (solo celular), como en las apps de mensajería --}}
        <nav class="fixed inset-x-0 bottom-0 z-20 border-t border-brand-100 bg-white pb-[env(safe-area-inset-bottom)] shadow-[0_-4px_16px_rgba(15,46,92,0.08)] lg:hidden"
             aria-label="Navegación principal">
            <div class="grid grid-cols-5">
                @foreach (collect($links)->where('barra', true) as $link)
                    @if (! empty($link['centro']))
                        {{-- Botón central de cobro: más grande, verde y levantado --}}
                        <a href="{{ route($link['route']) }}" class="flex flex-col items-center pb-2 text-xs font-bold text-emerald-700">
                            <span class="-mt-6 flex h-16 w-16 items-center justify-center rounded-full border-4 border-white bg-emerald-600 text-white shadow-lg shadow-emerald-600/40 active:scale-95 {{ $esActiva($link) ? 'ring-4 ring-emerald-200' : '' }}">
                                <x-icon :name="$link['icon']" class="h-8 w-8" />
                            </span>
                            {{ $link['label'] }}
                        </a>
                    @else
                        <a href="{{ route($link['route']) }}"
                           class="flex flex-col items-center gap-0.5 py-2 text-xs font-semibold {{ $esActiva($link) ? 'text-brand-600' : 'text-ink/60' }}">
                            <span class="flex h-9 w-14 items-center justify-center rounded-full {{ $esActiva($link) ? 'bg-accent-soft' : '' }}">
                                <x-icon :name="$link['icon']" class="h-6 w-6" />
                            </span>
                            {{ $link['label'] }}
                        </a>
                    @endif
                @endforeach
                <button type="button" data-menu-toggle aria-expanded="false" aria-controls="mobile-nav"
                        class="flex flex-col items-center gap-0.5 py-2 text-xs font-semibold {{ $enMas ? 'text-brand-600' : 'text-ink/60' }}">
                    <span class="flex h-9 w-14 items-center justify-center rounded-full {{ $enMas ? 'bg-accent-soft' : '' }}">
                        <x-icon name="menu" class="h-6 w-6" />
                    </span>
                    Más
                </button>
            </div>
        </nav>

        <main class="px-4 pb-28 pt-5 sm:px-8 lg:px-10 lg:py-8">
            <div class="mx-auto max-w-5xl">
                @if (session('status') && ! session('celebrar'))
                    <div data-aviso class="mb-6 flex items-center gap-3 rounded-xl border-2 border-emerald-300 bg-emerald-50 px-4 py-4 text-base font-semibold text-emerald-800">
                        <x-icon name="check-circle" class="h-7 w-7" />
                        {{ session('status') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-6 flex items-center gap-3 rounded-xl border-2 border-rose-300 bg-rose-50 px-4 py-4 text-base font-semibold text-rose-800">
                        <x-icon name="alert" class="h-7 w-7" />
                        {{ session('error') }}
                    </div>
                @endif

                <div class="animate-entrada">
                    {{ $slot }}
                </div>
            </div>
        </main>
    </div>

    {{-- Ventana de confirmación (la usan los formularios con data-confirm) --}}
    <div id="confirmar" role="alertdialog" aria-modal="true" aria-labelledby="confirmar-titulo"
         class="fixed inset-0 z-50 hidden items-end justify-center bg-black/50 p-4 sm:items-center">
        <div class="animate-subir w-full max-w-md rounded-3xl bg-white p-6 text-center shadow-2xl">
            <div data-confirmar-icono="peligro" class="mx-auto h-16 w-16 items-center justify-center rounded-full bg-rose-100 text-rose-600 [&:not(.hidden)]:flex">
                <x-icon name="alert" class="h-9 w-9" />
            </div>
            <div data-confirmar-icono="exito" class="mx-auto hidden h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 [&:not(.hidden)]:flex">
                <x-icon name="cash" class="h-9 w-9" />
            </div>
            <h2 id="confirmar-titulo" data-confirmar-titulo class="mt-4 font-display text-xl font-bold"></h2>
            <p data-confirmar-detalle class="mt-2 text-base text-ink/70"></p>
            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" data-confirmar-cancelar
                        class="rounded-xl border-2 border-brand-100 py-3.5 text-lg font-bold text-ink hover:bg-brand-50">No, regresar</button>
                <button type="button" data-confirmar-ok
                        class="rounded-xl bg-rose-600 py-3.5 text-lg font-bold text-white hover:bg-rose-700"></button>
            </div>
        </div>
    </div>

    {{-- Celebración al registrar un pago --}}
    @if ($c = session('celebrar'))
        <div id="celebrar" role="dialog" aria-modal="true" aria-labelledby="celebrar-titulo"
             class="fixed inset-0 z-50 flex items-end justify-center bg-black/50 p-4 sm:items-center">
            <div class="animate-subir w-full max-w-md rounded-3xl bg-white p-6 text-center shadow-2xl">
                <div class="animate-rebote mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-emerald-500 text-white shadow-lg shadow-emerald-500/40">
                    <x-icon name="check-circle" class="h-12 w-12" />
                </div>
                <h2 id="celebrar-titulo" class="mt-4 font-display text-2xl font-bold">¡Pago registrado! 🎉</h2>
                <p class="mt-2 text-3xl font-bold text-emerald-600">{{ $c['monto'] }}</p>
                <p class="mt-1 text-lg font-semibold">{{ $c['cliente'] }}</p>
                <div class="mt-4 space-y-1 rounded-2xl bg-paper p-4 text-left text-base">
                    @if (! empty($c['meses']))
                        <p>🗓️ {{ ($c['cantidad_meses'] ?? 1) === 1 ? 'Mes pagado' : ($c['cantidad_meses'].' meses pagados') }}: <strong>{{ $c['meses'] }}</strong></p>
                    @endif
                    <p>🧾 Recibo <strong>{{ $c['folio'] }}</strong></p>
                    <p>📅 Siguiente pago: <strong>{{ $c['siguiente'] }}</strong></p>
                    <p>{{ $c['correo'] ? '📧 Recibo enviado a '.$c['correo'] : '📧 Este cliente no tiene correo registrado' }}</p>
                </div>
                <div class="mt-5 grid gap-3">
                    @if ($c['whatsapp'])
                        <a href="{{ $c['whatsapp'] }}" target="_blank" rel="noopener"
                           class="flex items-center justify-center gap-2 rounded-xl bg-[#25d366] py-3.5 text-lg font-bold text-white hover:bg-[#1fb857]">
                            <x-icon name="whatsapp" class="h-6 w-6" /> Avisar por WhatsApp
                        </a>
                    @endif
                    <x-compartir-recibo :url="route('recibos.show', $c['recibo_id']).'?descargar=1'" :folio="$c['folio']"
                        class="flex items-center justify-center gap-2 rounded-xl border-2 border-brand-100 py-3 text-lg font-bold text-brand-700 hover:bg-brand-50" />
                    @unless (request()->routeIs('clientes.show'))
                        <a href="{{ route('clientes.show', $c['cliente_id']) }}"
                           class="text-base font-semibold text-brand-500">Ver ficha del cliente</a>
                    @endunless
                    <button type="button" data-celebrar-cerrar
                            class="rounded-xl bg-brand-500 py-3.5 text-lg font-bold text-white hover:bg-brand-600">Listo</button>
                    @if (! empty($c['pago_id']))
                        <form method="POST" action="{{ route('suscripciones.pagos.destroy', [$c['suscripcion_id'], $c['pago_id']]) }}">
                            @csrf @method('DELETE')
                            @if ($c['volver'] ?? null)
                                <input type="hidden" name="volver" value="{{ $c['volver'] }}">
                            @endif
                            <button class="w-full py-2 text-base font-semibold text-rose-600">↩️ Me equivoqué, deshacer este cobro</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endif
</body>
</html>
