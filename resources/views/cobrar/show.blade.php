@php
    $cliente = $suscripcion->cliente;
    $precio = (float) $suscripcion->plan->precio;
    $hoy = now()->toDateString();
    $ayer = now()->subDay()->toDateString();
    $fecha = old('fecha_pago', $hoy);
@endphp

<x-app-layout :title="'Cobrar'">
    <x-pasos :actual="2" />

    <a href="{{ route('cobrar') }}" class="mt-4 inline-flex items-center gap-1 text-base font-semibold text-brand-500">
        ← Elegir a otro cliente
    </a>

    <div class="mt-3 flex items-center gap-4 rounded-2xl border border-brand-100 bg-white p-4 shadow-sm">
        <x-avatar :nombre="$cliente->nombre" size="lg" />
        <div class="min-w-0">
            <h1 class="font-display text-2xl font-bold leading-tight">{{ $cliente->nombre }}</h1>
            <p class="text-base text-ink/70">{{ $suscripcion->plan->nombre }}</p>
            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                <x-pill :estado="$suscripcion->estado" />
                <span class="text-sm text-ink/70">le tocaba el {{ $suscripcion->fecha_proximo_pago->translatedFormat('d \d\e F') }}</span>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('suscripciones.pagos.store', $suscripcion) }}" class="mt-5 space-y-5">
        @csrf
        <input type="hidden" name="volver" value="cobrar">

        <div class="tarjeta-form">
            <div>
                <label for="monto" class="etiqueta text-lg">¿Cuánto te pagó?</label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-3xl font-bold text-ink/40">$</span>
                    <input id="monto" type="number" step="0.01" min="0" name="monto" inputmode="decimal" required
                           value="{{ old('monto', $precio) }}"
                           class="campo py-4 pl-11 text-4xl font-bold tabular-nums">
                </div>
                @error('monto') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
                <button type="button" data-poner-valor="monto" data-valor="{{ $precio }}"
                        class="mt-2 rounded-full border-2 border-brand-100 bg-brand-50 px-4 py-2 text-base font-semibold text-brand-700">
                    Precio del plan: ${{ number_format($precio, 2) }}
                </button>
            </div>

            <div>
                <span class="etiqueta text-lg">¿Qué día te pagó?</span>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['Hoy' => $hoy, 'Ayer' => $ayer] as $texto => $valor)
                        <button type="button" data-poner-valor="fecha_pago" data-valor="{{ $valor }}" data-grupo="fecha"
                                class="rounded-xl border-2 py-3 text-lg font-bold {{ $fecha === $valor ? 'border-brand-500 bg-brand-50 text-brand-700' : 'border-brand-100 bg-white' }}">
                            {{ $texto }}
                        </button>
                    @endforeach
                    <label for="fecha_pago" class="flex items-center justify-center rounded-xl border-2 border-brand-100 bg-white py-3 text-lg font-bold">
                        Otro día
                    </label>
                </div>
                <input id="fecha_pago" type="date" name="fecha_pago" value="{{ $fecha }}" required class="campo mt-2">
                @error('fecha_pago') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>

            <details class="group" @if (old('notas')) open @endif>
                <summary class="cursor-pointer list-none text-base font-semibold text-brand-500">
                    <span class="group-open:hidden">+ Agregar una nota</span>
                    <span class="hidden group-open:inline">Nota</span>
                </summary>
                <input id="notas" name="notas" value="{{ old('notas') }}" placeholder="Ej. pagó en efectivo" class="campo mt-2">
            </details>
        </div>

        <x-barra-guardar>
            <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-4 text-xl font-bold text-white shadow-lg shadow-emerald-600/30 hover:bg-emerald-700 active:scale-[0.98]">
                <x-icon name="check-circle" class="h-7 w-7" /> Guardar pago
            </button>
            <p class="mt-1.5 text-center text-sm text-ink/60">
                {{ $cliente->correo ? 'Se le enviará el recibo por correo.' : 'Se generará su recibo.' }}
            </p>
        </x-barra-guardar>
    </form>
</x-app-layout>
