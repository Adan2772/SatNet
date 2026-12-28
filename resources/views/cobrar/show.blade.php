@php
    use App\Models\Pago;
    use App\Models\Suscripcion;

    $cliente = $suscripcion->cliente;
    $precio = (float) $suscripcion->plan->precio;
    $dinero = fn (float $valor) => '$'.number_format($valor, fmod($valor, 1) == 0 ? 0 : 2);
    $hoy = now()->toDateString();
    $ayer = now()->subDay()->toDateString();
    $fecha = old('fecha_pago', $hoy);

    $adeudados = $suscripcion->mesesAdeudados();
    $maximo = min($suscripcion->maximoMesesPorCobrar(), Suscripcion::MAX_MESES);
    [$proximos] = $suscripcion->recorrerMeses($maximo);

    // Para cada cantidad de meses: qué meses cubre y cuánto es (lo usa el selector de + y −).
    $opciones = [];
    foreach (range(1, $maximo) as $n) {
        $opciones[$n] = [
            'texto' => Pago::describirMeses(array_slice($proximos, 0, $n)),
            'total' => $dinero($n * $precio),
            'cuenta' => $n === 1 ? '1 mes' : "{$n} meses × {$dinero($precio)}",
        ];
    }

    $inicial = (int) old('meses', max(1, $adeudados->count()));
    $inicial = max(1, min($inicial, $maximo));
@endphp

<x-app-layout :title="'Cobrar'">
    <x-pasos :actual="2" />

    <a href="{{ route('cobrar') }}" class="mt-4 inline-flex items-center gap-1 text-base font-semibold text-brand-500">
        ← Elegir a otro cliente
    </a>

    <div class="mt-3 rounded-2xl border border-brand-100 bg-white p-4 shadow-sm">
        <div class="flex items-center gap-4">
            <x-avatar :nombre="$cliente->nombre" size="lg" />
            <div class="min-w-0">
                <h1 class="font-display text-2xl font-bold leading-tight">{{ $cliente->nombre }}</h1>
                <p class="text-base text-ink/70">{{ $suscripcion->plan->nombre }} · {{ $dinero($precio) }} al mes</p>
                <div class="mt-1.5"><x-pill :estado="$suscripcion->estado" /></div>
            </div>
        </div>
        <x-meses-debe :suscripcion="$suscripcion" :adeudados="$adeudados" class="mt-3" />
        @if ($suscripcion->inicioSuspension())
            <p class="mt-2 rounded-xl bg-gray-100 px-3 py-2 text-sm text-gray-700">
                Está dado de baja: solo se le cobra lo que debía antes de la baja.
            </p>
        @endif
    </div>

    <form method="POST" action="{{ route('suscripciones.pagos.store', $suscripcion) }}" class="mt-5 space-y-5">
        @csrf
        <input type="hidden" name="volver" value="cobrar">

        <div class="tarjeta-form" data-selector-meses data-opciones="{{ json_encode($opciones) }}">
            <div>
                <span class="etiqueta text-lg">¿Cuántos meses pagó?</span>
                <div class="flex items-stretch gap-3">
                    <button type="button" data-meses-menos aria-label="Un mes menos"
                            class="w-16 shrink-0 rounded-2xl border-2 border-brand-100 bg-white text-4xl font-bold text-brand-700 active:bg-brand-50 disabled:opacity-30">−</button>
                    <label class="flex flex-1 flex-col items-center justify-center rounded-2xl border-2 border-brand-500 bg-brand-50 py-2">
                        <span class="sr-only">Meses</span>
                        <input id="meses" type="number" name="meses" min="1" max="{{ $maximo }}" value="{{ $inicial }}" inputmode="numeric"
                               class="w-24 bg-transparent text-center text-5xl font-bold tabular-nums text-brand-700 focus:outline-none">
                        <span data-meses-palabra class="text-base font-semibold text-brand-700">{{ $inicial === 1 ? 'mes' : 'meses' }}</span>
                    </label>
                    <button type="button" data-meses-mas aria-label="Un mes más"
                            class="w-16 shrink-0 rounded-2xl border-2 border-brand-100 bg-white text-4xl font-bold text-brand-700 active:bg-brand-50 disabled:opacity-30">+</button>
                </div>
                @error('meses') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror

                @if ($adeudados->count() > 1)
                    <button type="button" data-poner-valor="meses" data-valor="{{ min($adeudados->count(), $maximo) }}"
                            class="mt-2 rounded-full border-2 border-brand-100 bg-brand-50 px-4 py-2 text-base font-semibold text-brand-700">
                        Todo lo que debe: {{ $adeudados->count() }} meses
                    </button>
                @endif
            </div>

            <div class="rounded-2xl bg-emerald-50 p-4 text-center">
                <p class="text-sm font-semibold uppercase tracking-wide text-emerald-700">Cubre</p>
                <p data-meses-texto class="text-xl font-bold text-emerald-900">{{ $opciones[$inicial]['texto'] }}</p>
                <p class="mt-2 text-4xl font-bold tabular-nums text-emerald-700" data-meses-total>{{ $opciones[$inicial]['total'] }}</p>
                <p data-meses-cuenta class="text-sm text-emerald-800">{{ $opciones[$inicial]['cuenta'] }}</p>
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
                <x-icon name="check-circle" class="h-7 w-7" /> Cobrar <span data-meses-total class="tabular-nums">{{ $opciones[$inicial]['total'] }}</span>
            </button>
            <p class="mt-1.5 text-center text-sm text-ink/60">
                {{ $cliente->correo ? 'Se le enviará el recibo por correo.' : 'Se generará su recibo.' }}
            </p>
        </x-barra-guardar>
    </form>
</x-app-layout>
