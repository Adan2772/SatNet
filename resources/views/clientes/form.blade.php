@php
    $editando = $cliente->exists;
    $planElegido = old('plan_id', $suscripcion->plan_id ?? $planes->first()?->id);
    $diaElegido = (int) old('dia_pago', $suscripcion->dia_pago ?? now()->day);
@endphp

<x-app-layout :title="$editando ? 'Editar cliente' : 'Nuevo cliente'">
    <a href="{{ $editando ? route('clientes.show', $cliente) : route('clientes.index') }}" class="inline-flex items-center gap-1 text-base font-semibold text-brand-500">
        ← {{ $editando ? 'Regresar sin guardar' : 'Clientes' }}
    </a>
    <h1 class="mt-3 flex items-center gap-2 font-display text-2xl font-bold">
        {{ $editando ? '✏️ Editar cliente' : '🙋 Nuevo cliente' }}
    </h1>

    @if ($errors->any())
        <div class="mt-4 flex items-center gap-3 rounded-xl border-2 border-rose-300 bg-rose-50 px-4 py-3 text-base font-semibold text-rose-800">
            <x-icon name="alert" class="h-6 w-6" /> Revisa los campos marcados en rojo.
        </div>
    @endif

    <form method="POST"
          action="{{ $editando ? route('clientes.update', $cliente) : route('clientes.store') }}"
          class="mt-5 max-w-2xl space-y-5">
        @csrf
        @if ($editando) @method('PUT') @endif

        <section class="tarjeta-form">
            <h2 class="font-display text-lg font-bold">👤 Datos de la persona</h2>
            <div>
                <label for="nombre" class="etiqueta">Nombre completo</label>
                <input id="nombre" name="nombre" value="{{ old('nombre', $cliente->nombre) }}" required
                       autocomplete="name" autocapitalize="words" placeholder="Ej. María López" class="campo">
                @error('nombre') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>
            <div>
                <label for="telefono" class="etiqueta">Teléfono (WhatsApp)</label>
                <input id="telefono" type="tel" name="telefono" value="{{ old('telefono', $cliente->telefono) }}"
                       inputmode="tel" autocomplete="tel" placeholder="10 dígitos, ej. 449 123 4567" class="campo">
                @error('telefono') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>
            <div>
                <label for="correo" class="etiqueta">Correo <span class="font-normal text-ink/60">(si tiene)</span></label>
                <input id="correo" type="email" name="correo" value="{{ old('correo', $cliente->correo) }}"
                       inputmode="email" autocapitalize="none" autocomplete="email" class="campo">
                <p class="ayuda">Si tiene correo, se le mandan los recibos y recordatorios solos.</p>
                @error('correo') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>
            <div>
                <label for="direccion" class="etiqueta">Dirección <span class="font-normal text-ink/60">(si quieres)</span></label>
                <input id="direccion" name="direccion" value="{{ old('direccion', $cliente->direccion) }}"
                       autocomplete="street-address" placeholder="Calle, número, colonia" class="campo">
            </div>
        </section>

        <section class="tarjeta-form">
            <h2 class="font-display text-lg font-bold">📡 ¿Qué internet tiene?</h2>
            <div class="grid gap-2.5 sm:grid-cols-2">
                @foreach ($planes as $plan)
                    <label class="opcion-tarjeta">
                        <input type="radio" name="plan_id" value="{{ $plan->id }}" required @checked($planElegido == $plan->id)
                               class="h-6 w-6 shrink-0 border-brand-200 text-brand-600 focus:ring-brand-300">
                        <span class="min-w-0 flex-1">
                            <span class="block text-lg font-bold">{{ $plan->nombre }}</span>
                            <span class="block text-base text-ink/70">{{ $plan->velocidad_mbps }} Mb</span>
                        </span>
                        <span class="text-lg font-bold tabular-nums">${{ number_format($plan->precio, 0) }}</span>
                    </label>
                @endforeach
            </div>
            @error('plan_id') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
        </section>

        <section class="tarjeta-form">
            <h2 class="font-display text-lg font-bold">📅 ¿Qué día del mes paga?</h2>
            <fieldset>
                <legend class="sr-only">Día de pago</legend>
                <div class="grid grid-cols-7 gap-1.5">
                    @for ($dia = 1; $dia <= 31; $dia++)
                        <label class="relative">
                            <input type="radio" name="dia_pago" value="{{ $dia }}" required @checked($diaElegido === $dia) class="peer sr-only">
                            <span class="flex aspect-square cursor-pointer items-center justify-center rounded-xl border-2 border-brand-100 bg-white text-lg font-bold tabular-nums peer-checked:border-brand-500 peer-checked:bg-brand-500 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-brand-200">
                                {{ $dia }}
                            </span>
                        </label>
                    @endfor
                </div>
            </fieldset>
            <p class="ayuda">Si el mes no tiene ese día (ej. 31), se cobra el último día del mes.</p>
            @error('dia_pago') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror

            <details class="group rounded-xl bg-paper p-3" @if (old('fecha_proximo_pago') || $errors->has('fecha_proximo_pago')) open @endif>
                <summary class="cursor-pointer list-none text-base font-semibold text-brand-500">
                    <span class="group-open:hidden">+ Cambiar la fecha del próximo pago</span>
                    <span class="hidden group-open:inline">Próximo pago</span>
                </summary>
                <input id="fecha_proximo_pago" type="date" name="fecha_proximo_pago"
                       value="{{ old('fecha_proximo_pago', $suscripcion->fecha_proximo_pago?->toDateString()) }}" class="campo mt-2">
                <p class="ayuda">Déjala vacía y se calcula sola con el día de pago.</p>
                @error('fecha_proximo_pago') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </details>
        </section>

        <x-barra-guardar>
            <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-4 text-xl font-bold text-white shadow-lg hover:bg-brand-600 active:scale-[0.98]">
                <x-icon name="check-circle" class="h-7 w-7" /> {{ $editando ? 'Guardar cambios' : 'Guardar cliente' }}
            </button>
        </x-barra-guardar>
    </form>
</x-app-layout>
