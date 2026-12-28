<x-app-layout :title="'Reporte de cobros'">
    @php
        $rangos = [
            'Hoy' => [now(), now()],
            'Esta semana' => [now()->startOfWeek(), now()->endOfWeek()],
            'Este mes' => [now()->startOfMonth(), now()->endOfMonth()],
            'Mes pasado' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
        ];
        $esRango = fn ($r) => $desde->isSameDay($r[0]) && $hasta->isSameDay($r[1]);
        $personalizado = collect($rangos)->doesntContain(fn ($r) => $esRango($r));
    @endphp

    <h1 class="flex items-center gap-2 font-display text-2xl font-bold">
        <x-icon name="chart" class="h-7 w-7 text-brand-500" /> Reporte de cobros
    </h1>
    <p class="mt-1 text-base text-ink/70">¿Cuánto se ha cobrado?</p>

    <div class="-mx-4 mt-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
        @foreach ($rangos as $texto => $r)
            <a href="{{ route('reportes.pagos', ['desde' => $r[0]->format('Y-m-d'), 'hasta' => $r[1]->format('Y-m-d')]) }}"
               class="shrink-0 rounded-full border-2 px-4 py-2 text-base font-semibold {{ $esRango($r) ? 'border-brand-500 bg-brand-500 text-white' : 'border-brand-100 bg-white text-ink/70' }}">
                {{ $texto }}
            </a>
        @endforeach
    </div>

    <details class="mt-3 rounded-2xl border border-brand-100 bg-white p-4" @if ($personalizado) open @endif>
        <summary class="cursor-pointer list-none text-base font-semibold text-brand-500">📅 Elegir otras fechas</summary>
        <form method="GET" action="{{ route('reportes.pagos') }}" class="mt-3 grid grid-cols-2 gap-3">
            <div>
                <label for="desde" class="etiqueta">Desde</label>
                <input id="desde" type="date" name="desde" value="{{ $desde->format('Y-m-d') }}" class="campo">
            </div>
            <div>
                <label for="hasta" class="etiqueta">Hasta</label>
                <input id="hasta" type="date" name="hasta" value="{{ $hasta->format('Y-m-d') }}" class="campo">
            </div>
            <button type="submit" class="col-span-2 rounded-xl bg-brand-500 py-3 text-lg font-bold text-white">Ver</button>
        </form>
    </details>

    <div class="mt-4 rounded-2xl bg-linear-to-br from-brand-600 to-brand-400 p-5 text-white shadow-lg">
        <p class="text-base text-white/80">
            Total del {{ $desde->translatedFormat('d M') }} al {{ $hasta->translatedFormat('d M Y') }}
        </p>
        <p class="mt-1 text-4xl font-bold tabular-nums" data-contar="{{ $total }}" data-decimales="2" data-prefijo="$">${{ number_format($total, 2) }}</p>
        <p class="mt-1 text-base">{{ $pagos->count() }} {{ $pagos->count() === 1 ? 'pago' : 'pagos' }}</p>
        <a href="{{ route('reportes.pagos.exportar', ['desde' => $desde->format('Y-m-d'), 'hasta' => $hasta->format('Y-m-d')]) }}"
           class="mt-3 inline-flex items-center gap-1.5 rounded-xl bg-white/15 px-4 py-2.5 text-base font-bold text-white hover:bg-white/25">
            ⬇ Descargar para Excel
        </a>
    </div>

    @if ($pagos->isEmpty())
        <div class="mt-5 rounded-2xl border-2 border-dashed border-brand-200 bg-white px-4 py-12 text-center">
            <div class="text-5xl">🗓️</div>
            <p class="mt-3 text-lg font-semibold">No hay pagos en estas fechas</p>
        </div>
    @else
        {{-- Celular: tarjetas, del más reciente al más antiguo --}}
        <ul class="mt-5 space-y-2.5 md:hidden">
            @foreach ($pagos->reverse() as $pago)
                <li class="rounded-2xl border border-brand-100 bg-white p-4 shadow-sm">
                    <div class="flex items-center gap-3">
                        <x-avatar :nombre="$pago->suscripcion->cliente->nombre" size="sm" />
                        <a href="{{ route('clientes.show', $pago->suscripcion->cliente) }}" class="min-w-0 flex-1">
                            <span class="block truncate text-lg font-bold leading-tight">{{ $pago->suscripcion->cliente->nombre }}</span>
                            <span class="block text-base text-ink/70">{{ $pago->fecha_pago->translatedFormat('d \d\e F') }}</span>
                        </a>
                        <span class="text-xl font-bold tabular-nums text-emerald-700">${{ number_format($pago->monto, 2) }}</span>
                    </div>
                    @if ($pago->recibo)
                        <div class="mt-3 border-t border-brand-100 pt-3">
                            <x-compartir-recibo :url="route('recibos.show', $pago->recibo).'?descargar=1'" :folio="$pago->recibo->folio"
                                :texto="'Compartir recibo '.$pago->recibo->folio"
                                class="rounded-lg bg-brand-50 px-3 py-2 text-base font-semibold text-brand-700" />
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>

        {{-- Computadora: tabla --}}
        <div class="mt-5 hidden overflow-hidden rounded-2xl border border-brand-100 bg-white md:block">
            <table class="w-full text-base">
                <thead class="border-b border-brand-100 bg-brand-50/60 text-left text-sm font-semibold text-ink/70">
                    <tr>
                        <th class="px-4 py-3">Fecha</th>
                        <th class="px-4 py-3">Cliente</th>
                        <th class="px-4 py-3">Plan</th>
                        <th class="px-4 py-3">Recibo</th>
                        <th class="px-4 py-3 text-right">Monto</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-100">
                    @foreach ($pagos as $pago)
                        <tr>
                            <td class="px-4 py-3 text-ink/70">{{ $pago->fecha_pago->translatedFormat('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('clientes.show', $pago->suscripcion->cliente) }}" class="font-semibold hover:text-brand-600">
                                    {{ $pago->suscripcion->cliente->nombre }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-ink/70">{{ $pago->suscripcion->plan->nombre }}</td>
                            <td class="px-4 py-3 text-sm">
                                @if ($pago->recibo)
                                    <a href="{{ route('recibos.show', $pago->recibo) }}?descargar=1" class="font-mono text-brand-600 hover:text-brand-700" title="Descargar PDF">
                                        {{ $pago->recibo->folio }} ⬇
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums">${{ number_format($pago->monto, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-app-layout>
