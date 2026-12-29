@php
    $total = $pendientes->count();
    $faltan = $total - $avisadosHoy;
@endphp

<x-app-layout :title="'Avisar'">
    <h1 class="flex items-center gap-2 font-display text-2xl font-bold">
        <x-icon name="whatsapp" class="h-7 w-7 text-[#128c4a]" /> Avisar a los que deben
    </h1>
    <p class="mt-1 text-base text-ink/70">
        Toca <strong>Recordar por WhatsApp</strong>: se abre WhatsApp con el mensaje listo. Envíalo y regresa aquí para seguir con el siguiente.
    </p>

    @if ($total === 0)
        <div class="mt-5 rounded-2xl border-2 border-dashed border-emerald-300 bg-emerald-50 px-4 py-12 text-center">
            <div class="text-5xl">🎉</div>
            <p class="mt-3 text-lg font-semibold text-emerald-800">Nadie debe nada</p>
            <p class="text-base text-ink/70">Todos los clientes están al día.</p>
        </div>
    @else
        <div class="mt-4 grid grid-cols-2 gap-3">
            <div class="rounded-2xl border-2 border-amber-200 bg-amber-50 p-3 text-center">
                <p class="text-3xl font-bold tabular-nums text-amber-700">{{ $faltan }}</p>
                <p class="text-sm font-semibold text-amber-800">Faltan por avisar hoy</p>
            </div>
            <div class="rounded-2xl border-2 border-emerald-200 bg-emerald-50 p-3 text-center">
                <p class="text-3xl font-bold tabular-nums text-emerald-700">{{ $avisadosHoy }}</p>
                <p class="text-sm font-semibold text-emerald-800">Ya avisados hoy</p>
            </div>
        </div>

        <ul class="mt-5 space-y-3">
            @foreach ($pendientes as ['suscripcion' => $suscripcion, 'adeudados' => $adeudados])
                @php
                    $avisadoHoy = (bool) $suscripcion->ultimoAvisoWhatsapp?->esDeHoy();
                    $cantidad = $adeudados->count();
                    $deuda = $cantidad * (float) $suscripcion->plan->precio;
                @endphp
                <li class="rounded-2xl border bg-white p-4 shadow-sm {{ $avisadoHoy ? 'border-emerald-200 opacity-75' : 'border-brand-100' }}">
                    <a href="{{ route('clientes.show', $suscripcion->cliente) }}" class="flex items-center gap-3">
                        <x-avatar :nombre="$suscripcion->cliente->nombre" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-lg font-bold leading-tight">{{ $suscripcion->cliente->nombre }}</span>
                            <span class="mt-0.5 block text-base font-semibold text-rose-700">
                                Debe {{ $cantidad === 1 ? '1 mes' : "{$cantidad} meses" }} · ${{ number_format($deuda, fmod($deuda, 1) == 0 ? 0 : 2) }}
                            </span>
                        </span>
                    </a>

                    <details class="mt-3 rounded-xl bg-paper px-3 py-2">
                        <summary class="cursor-pointer text-base font-semibold text-brand-500">Ver el mensaje</summary>
                        <p class="mt-2 text-base text-ink/80">{{ $suscripcion->mensajeRecordatorio($adeudados) }}</p>
                    </details>

                    <x-boton-avisar :suscripcion="$suscripcion" :adeudados="$adeudados" grande class="mt-3" />
                </li>
            @endforeach
        </ul>
    @endif
</x-app-layout>
