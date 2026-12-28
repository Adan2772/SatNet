<x-app-layout :title="'Calendario'">
    <h1 class="flex items-center gap-2 font-display text-2xl font-bold">
        <x-icon name="calendar" class="h-7 w-7 text-brand-500" /> Calendario de cobros
    </h1>
    <p class="mt-1 text-base text-ink/70">{{ now()->translatedFormat('l j \d\e F') }} · {{ $total }} {{ $total === 1 ? 'cliente activo' : 'clientes activos' }}</p>

    @php
        $secciones = [
            'atrasados' => ['⚠️ Atrasados', 'Ya pasó su fecha de pago', 'text-rose-700'],
            'hoy' => ['📌 Hoy', 'Les toca pagar hoy', 'text-brand-700'],
            'semana' => ['🗓️ Próximos 7 días', 'Para ir avisando', 'text-ink'],
        ];
    @endphp

    <div class="mt-5 space-y-6">
        @foreach ($secciones as $clave => [$titulo, $subtitulo, $color])
            <section>
                <div class="mb-2 flex items-baseline justify-between gap-3">
                    <h2 class="font-display text-xl font-bold {{ $color }}">{{ $titulo }}</h2>
                    <span class="text-base font-semibold text-ink/60">{{ $agenda[$clave]->count() }}</span>
                </div>
                @if ($agenda[$clave]->isEmpty())
                    <p class="rounded-2xl border-2 border-dashed border-brand-100 bg-white px-4 py-5 text-center text-base text-ink/60">
                        {{ $clave === 'atrasados' ? '🎉 Nadie atrasado' : 'Nadie por ahora' }}
                    </p>
                @else
                    <ul class="space-y-2">
                        @foreach ($agenda[$clave] as $suscripcion)
                            <li class="flex items-center gap-3 rounded-2xl border border-brand-100 bg-white p-3 shadow-sm">
                                <x-avatar :nombre="$suscripcion->cliente->nombre" size="sm" />
                                <a href="{{ route('clientes.show', $suscripcion->cliente) }}" class="min-w-0 flex-1">
                                    <span class="block truncate text-lg font-bold leading-tight">{{ $suscripcion->cliente->nombre }}</span>
                                    <span class="block text-sm text-ink/70">
                                        {{ $suscripcion->fecha_proximo_pago->translatedFormat('l d \d\e M') }} · ${{ number_format($suscripcion->plan->precio, 0) }}
                                    </span>
                                </a>
                                <a href="{{ route('cobrar.show', $suscripcion) }}"
                                   class="flex shrink-0 flex-col items-center rounded-xl bg-emerald-600 px-3 py-2 text-xs font-bold text-white active:bg-emerald-700">
                                    <x-icon name="cash" class="h-5 w-5" /> Cobrar
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </div>

    <details class="mt-8 rounded-2xl border border-brand-100 bg-white p-4" open>
        <summary class="cursor-pointer list-none font-display text-lg font-bold">
            📆 Todos por día del mes <span class="text-base font-normal text-ink/60">(se repite cada mes)</span>
        </summary>

        <div class="mt-4 grid gap-6 lg:grid-cols-3">
            @foreach ($grupos as $titulo => $porDia)
                <div>
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="font-display text-base font-bold">{{ $titulo }}</h3>
                        <span class="text-sm text-ink/60">{{ $porDia->flatten()->count() }}</span>
                    </div>

                    <div class="space-y-3">
                        @forelse ($porDia as $dia => $suscripciones)
                            <div class="rounded-xl border border-brand-100 bg-paper p-3">
                                <div class="mb-2 flex items-center gap-2">
                                    <span class="flex h-9 min-w-9 items-center justify-center rounded-lg bg-brand-500 px-2 text-base font-bold text-white">{{ $dia }}</span>
                                    <span class="text-base font-semibold">Día {{ $dia }}</span>
                                </div>
                                <ul class="space-y-2">
                                    @foreach ($suscripciones as $suscripcion)
                                        <li class="flex items-center justify-between gap-2 text-base">
                                            <a href="{{ route('clientes.show', $suscripcion->cliente) }}" class="truncate font-semibold hover:text-brand-600">
                                                {{ $suscripcion->cliente->nombre }}
                                            </a>
                                            <x-pill :estado="$suscripcion->estado" />
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @empty
                            <p class="rounded-xl border border-dashed border-brand-200 px-4 py-5 text-center text-base text-ink/50">
                                Sin clientes en estos días.
                            </p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </details>
</x-app-layout>
