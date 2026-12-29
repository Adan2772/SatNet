<x-app-layout :title="'Inicio'">
    @php
        $hora = (int) now()->format('G');
        $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
        $nombre = explode(' ', trim(auth()->user()->name))[0];
        $porCobrar = $enTolerancia + $vencidos;

        $tarjetas = [
            ['valor' => $alDia, 'label' => 'Al día', 'icon' => 'check-circle', 'estado' => 'al_dia',
             'clase' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'icono' => 'bg-emerald-500'],
            ['valor' => $enTolerancia, 'label' => 'Por pagar', 'icon' => 'clock', 'estado' => 'tolerancia',
             'clase' => 'bg-amber-50 border-amber-200 text-amber-800', 'icono' => 'bg-amber-500'],
            ['valor' => $vencidos, 'label' => 'Atrasados', 'icon' => 'alert', 'estado' => 'vencido',
             'clase' => 'bg-rose-50 border-rose-200 text-rose-800', 'icono' => 'bg-rose-500'],
        ];
    @endphp

    <div class="rounded-2xl bg-linear-to-br from-brand-600 to-brand-400 p-5 text-white shadow-lg">
        <p class="text-base text-white/80">{{ now()->translatedFormat('l j \d\e F') }}</p>
        <h1 class="mt-1 font-display text-2xl font-bold sm:text-3xl">{{ $saludo }}, {{ $nombre }} 👋</h1>
        <p class="mt-2 text-lg">
            @if ($porCobrar === 0)
                ¡Todos tus clientes están al día! 🎉
            @elseif ($porCobrar === 1)
                Hoy tienes <strong>1 cliente</strong> por cobrar.
            @else
                Hoy tienes <strong>{{ $porCobrar }} clientes</strong> por cobrar.
            @endif
        </p>
    </div>

    <button type="button" data-instalar
            class="mt-4 hidden w-full items-center gap-3 rounded-2xl border-2 border-dashed border-accent bg-accent-soft p-4 text-left">
        <span class="text-3xl">📲</span>
        <span>
            <span class="block text-lg font-bold text-brand-700">Instalar SATNET en tu teléfono</span>
            <span class="block text-base text-ink/70">Tendrás un icono en tu pantalla, como cualquier app.</span>
        </span>
    </button>

    <div class="mt-5 grid grid-cols-3 gap-3">
        @foreach ($tarjetas as $t)
            <a href="{{ route('clientes.index', ['estado' => $t['estado']]) }}"
               class="flex flex-col items-center rounded-2xl border-2 p-3 text-center transition active:scale-95 sm:p-4 {{ $t['clase'] }}">
                <span class="flex h-11 w-11 items-center justify-center rounded-full text-white {{ $t['icono'] }}">
                    <x-icon :name="$t['icon']" class="h-6 w-6" />
                </span>
                <span class="mt-2 text-3xl font-bold tabular-nums" data-contar="{{ $t['valor'] }}">{{ $t['valor'] }}</span>
                <span class="text-sm font-semibold sm:text-base">{{ $t['label'] }}</span>
            </a>
        @endforeach
    </div>

    @if ($enTolerancia + $vencidos > 0)
        <a href="{{ route('avisos.index') }}"
           class="mt-3 flex items-center gap-4 rounded-2xl border-2 border-[#25d366] bg-[#e7f8ee] p-4 text-[#0d6b39] transition active:scale-[0.98]">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#25d366] text-white">
                <x-icon name="whatsapp" class="h-7 w-7" />
            </span>
            <span class="flex-1">
                <span class="block text-lg font-bold">Avisar por WhatsApp</span>
                <span class="block text-base">{{ $enTolerancia + $vencidos === 1 ? '1 cliente debe' : ($enTolerancia + $vencidos).' clientes deben' }}. Recuérdales con un toque.</span>
            </span>
            <x-icon name="chevron-right" class="h-6 w-6" />
        </a>
    @endif

    <a href="{{ route('reportes.pagos') }}" class="mt-3 flex items-center gap-4 rounded-2xl border-2 border-brand-100 bg-white p-4 transition active:scale-[0.98]">
        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-accent text-white">
            <x-icon name="cash" class="h-7 w-7" />
        </span>
        <span class="flex-1">
            <span class="block text-base font-semibold text-ink/70">Cobrado en {{ now()->translatedFormat('F') }}</span>
            <span class="block text-3xl font-bold tabular-nums" data-contar="{{ $cobradoEsteMes }}" data-decimales="2" data-prefijo="$">${{ number_format($cobradoEsteMes, 2) }}</span>
        </span>
        <x-icon name="chevron-right" class="h-6 w-6 text-ink/40" />
    </a>

    <section class="mt-8">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="flex items-center gap-2 font-display text-xl font-bold">
                <x-icon name="clock" class="h-6 w-6 text-amber-500" /> Clientes por cobrar
            </h2>
            <a href="{{ route('clientes.index') }}" class="shrink-0 text-base font-semibold text-brand-500 hover:text-brand-700">Ver todos →</a>
        </div>

        @if ($proximosVencimientos->isEmpty())
            <div class="rounded-2xl border-2 border-dashed border-emerald-300 bg-emerald-50 px-4 py-10 text-center">
                <div class="text-5xl">🛰️</div>
                <p class="mt-3 text-lg font-semibold text-emerald-800">¡Nadie debe nada!</p>
                <p class="text-base text-emerald-700">Todos tus clientes están al corriente.</p>
            </div>
        @else
            <div class="grid gap-3 md:grid-cols-2">
                @foreach ($proximosVencimientos as $suscripcion)
                    <x-cliente-card :cliente="$suscripcion->cliente" :suscripcion="$suscripcion" />
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-8">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="flex items-center gap-2 font-display text-xl font-bold">
                <x-icon name="chart" class="h-6 w-6 text-accent" /> Lo cobrado por mes
            </h2>
            <a href="{{ route('reportes.pagos') }}" class="shrink-0 text-base font-semibold text-brand-500 hover:text-brand-700">Ver detalle →</a>
        </div>
        <div class="rounded-2xl border border-brand-100 bg-white p-4">
            @php $maximo = max(1, $ingresosPorMes->max('total')); @endphp
            <div class="space-y-4">
                @foreach ($ingresosPorMes as $mes)
                    <div>
                        <div class="flex items-center justify-between text-base">
                            <span class="font-semibold capitalize text-ink/80">{{ $mes['etiqueta'] }}</span>
                            <span class="font-bold tabular-nums">${{ number_format($mes['total'], 2) }}</span>
                        </div>
                        <div class="mt-1 h-4 rounded-full bg-accent-soft">
                            <div class="h-4 rounded-full bg-linear-to-r from-accent to-brand-400"
                                 style="width: {{ max(3, round($mes['total'] / $maximo * 100)) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</x-app-layout>
