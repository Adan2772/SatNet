<x-app-layout :title="'Corregir pago'">
    <a href="{{ route('clientes.show', $suscripcion->cliente) }}" class="inline-flex items-center gap-1 text-base font-semibold text-brand-500">
        ← Regresar sin guardar
    </a>
    <h1 class="mt-3 font-display text-2xl font-bold">✏️ Corregir pago</h1>
    <p class="mt-1 text-base text-ink/70">{{ $suscripcion->cliente->nombre }} — pago del {{ $pago->fecha_pago->translatedFormat('d \d\e F Y') }}</p>
    @if ($pago->meses_texto)
        <p class="mt-1 text-base font-semibold text-emerald-800">🗓️ Cubre: {{ $pago->meses_texto }}</p>
        <p class="text-sm text-ink/60">Para cambiar los meses, anula este pago y vuelve a cobrarlo.</p>
    @endif

    <form method="POST" action="{{ route('suscripciones.pagos.update', [$suscripcion, $pago]) }}" class="mt-5 max-w-lg space-y-5">
        @csrf
        @method('PUT')

        <div class="tarjeta-form">
            <div>
                <label for="monto" class="etiqueta">¿Cuánto pagó?</label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-2xl font-bold text-ink/40">$</span>
                    <input id="monto" type="number" step="0.01" min="0" name="monto" inputmode="decimal" required
                           value="{{ old('monto', $pago->monto) }}" class="campo pl-10 text-2xl font-bold tabular-nums">
                </div>
                @error('monto') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>

            <div>
                <label for="fecha_pago" class="etiqueta">¿Qué día pagó?</label>
                <input id="fecha_pago" type="date" name="fecha_pago" required
                       value="{{ old('fecha_pago', $pago->fecha_pago->toDateString()) }}" class="campo">
                @error('fecha_pago') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>

            <div>
                <label for="notas" class="etiqueta">Nota <span class="font-normal text-ink/60">(si quieres)</span></label>
                <input id="notas" name="notas" value="{{ old('notas', $pago->notas) }}" class="campo">
            </div>

            <p class="rounded-xl bg-amber-50 p-3 text-base text-amber-900">
                💡 Si el cliente ya recibió su recibo por correo, no se le vuelve a mandar. El PDF sí sale corregido si lo descargas de nuevo.
            </p>
        </div>

        <x-barra-guardar>
            <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-4 text-xl font-bold text-white shadow-lg hover:bg-brand-600 active:scale-[0.98]">
                <x-icon name="check-circle" class="h-7 w-7" /> Guardar cambios
            </button>
        </x-barra-guardar>
    </form>
</x-app-layout>
