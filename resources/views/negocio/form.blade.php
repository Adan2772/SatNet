<x-app-layout title="Datos de mi negocio">
    <h1 class="font-display text-2xl font-bold">🏪 Datos de mi negocio</h1>
    <p class="mt-1 text-base text-ink/70">Esto sale en la tarjeta de bienvenida que se manda a los clientes nuevos. Si dejas un dato vacío, no aparece.</p>

    <form method="POST" action="{{ route('negocio.update') }}" class="mt-5 max-w-lg space-y-5">
        @csrf @method('PUT')

        <div class="tarjeta-form">
            <div>
                <label for="nombre_negocio" class="etiqueta">Nombre del negocio</label>
                <input id="nombre_negocio" name="nombre_negocio" value="{{ old('nombre_negocio', $negocio['nombre_negocio']) }}" required maxlength="60" class="campo">
                @error('nombre_negocio') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>
            <div>
                <label for="telefono_contacto" class="etiqueta">📞 Teléfono para dudas, reportes y recibos</label>
                <input id="telefono_contacto" name="telefono_contacto" value="{{ old('telefono_contacto', $negocio['telefono_contacto']) }}" inputmode="tel" maxlength="30" class="campo">
                @error('telefono_contacto') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>
        </div>

        <div class="tarjeta-form">
            <h2 class="font-display text-lg font-bold">💵 Cómo pagan</h2>
            <div>
                <label for="formas_pago" class="etiqueta">Formas de pago</label>
                <input id="formas_pago" name="formas_pago" value="{{ old('formas_pago', $negocio['formas_pago']) }}" maxlength="120" placeholder="Ej. Efectivo o transferencia" class="campo">
            </div>
            <div>
                <label for="datos_transferencia" class="etiqueta">Datos para transferencia <span class="font-normal text-ink/60">(si quieres)</span></label>
                <textarea id="datos_transferencia" name="datos_transferencia" rows="2" maxlength="200" placeholder="Ej. BBVA · CLABE 012 345 678901234567 · a nombre de …" class="campo">{{ old('datos_transferencia', $negocio['datos_transferencia']) }}</textarea>
            </div>
            <div>
                <label for="lugar_pago" class="etiqueta">Dónde pueden pagar</label>
                <input id="lugar_pago" name="lugar_pago" value="{{ old('lugar_pago', $negocio['lugar_pago']) }}" maxlength="120" placeholder="Ej. Papelería Conchita" class="campo">
                <p class="ayuda">Sale como: “Puedes pagar tu servicio en <strong>{{ $negocio['lugar_pago'] ?: '…' }}</strong>.”</p>
            </div>
        </div>

        <div class="tarjeta-form">
            <h2 class="font-display text-lg font-bold">⏳ Tolerancia y avisos</h2>
            <p class="text-base text-ink/70">Los clientes tienen <strong>{{ config('satnet.tolerancia_dias') }} días</strong> de tolerancia después de su fecha de pago.</p>
            <div>
                <label for="aviso_suspension" class="etiqueta">Qué pasa si no pagan a tiempo</label>
                <textarea id="aviso_suspension" name="aviso_suspension" rows="2" maxlength="200" class="campo">{{ old('aviso_suspension', $negocio['aviso_suspension']) }}</textarea>
            </div>
            <div>
                <label for="nota" class="etiqueta">Mensaje importante</label>
                <textarea id="nota" name="nota" rows="4" maxlength="400" class="campo">{{ old('nota', $negocio['nota']) }}</textarea>
            </div>
        </div>

        <x-barra-guardar>
            <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-4 text-xl font-bold text-white shadow-lg hover:bg-brand-600 active:scale-[0.98]">
                <x-icon name="check-circle" class="h-7 w-7" /> Guardar
            </button>
        </x-barra-guardar>
    </form>
</x-app-layout>
