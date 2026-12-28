@php $editando = $plan->exists; @endphp

<x-app-layout :title="$editando ? 'Editar oferta' : 'Nueva oferta'">
    <a href="{{ route('planes.index') }}" class="inline-flex items-center gap-1 text-base font-semibold text-brand-500">
        ← Ofertas
    </a>
    <h1 class="mt-3 font-display text-2xl font-bold">{{ $editando ? 'Editar oferta' : 'Nueva oferta' }}</h1>

    <form method="POST"
          action="{{ $editando ? route('planes.update', $plan) : route('planes.store') }}"
          class="mt-5 max-w-lg space-y-5">
        @csrf
        @if ($editando) @method('PUT') @endif

        <div class="tarjeta-form">
            <div>
                <label for="nombre" class="etiqueta">Nombre de la oferta</label>
                <input id="nombre" name="nombre" value="{{ old('nombre', $plan->nombre) }}" required placeholder="Ej. Plan 20 Mb" class="campo">
                @error('nombre') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="velocidad_mbps" class="etiqueta">Velocidad (Mb)</label>
                    <input id="velocidad_mbps" type="number" min="1" name="velocidad_mbps" inputmode="numeric" required
                           value="{{ old('velocidad_mbps', $plan->velocidad_mbps) }}" class="campo">
                    @error('velocidad_mbps') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="precio" class="etiqueta">Precio al mes</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-lg font-bold text-ink/40">$</span>
                        <input id="precio" type="number" step="0.01" min="0" name="precio" inputmode="decimal" required
                               value="{{ old('precio', $plan->precio) }}" class="campo pl-8">
                    </div>
                    @error('precio') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="descripcion" class="etiqueta">Descripción <span class="font-normal text-ink/60">(si quieres)</span></label>
                <textarea id="descripcion" name="descripcion" rows="3" class="campo">{{ old('descripcion', $plan->descripcion) }}</textarea>
            </div>

            <label class="opcion-tarjeta">
                <input type="checkbox" name="activo" value="1" @checked(old('activo', $plan->activo ?? true))
                       class="h-6 w-6 rounded border-brand-200 text-brand-600 focus:ring-brand-300">
                <span>
                    <span class="block text-base font-bold">Oferta disponible</span>
                    <span class="block text-sm text-ink/70">Aparece al dar de alta clientes nuevos.</span>
                </span>
            </label>
        </div>

        <x-barra-guardar>
            <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-4 text-xl font-bold text-white shadow-lg hover:bg-brand-600 active:scale-[0.98]">
                <x-icon name="check-circle" class="h-7 w-7" /> {{ $editando ? 'Guardar cambios' : 'Crear oferta' }}
            </button>
        </x-barra-guardar>
    </form>
</x-app-layout>
