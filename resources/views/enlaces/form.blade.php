@php
    $editando = $enlace->exists;
    $estadoElegido = old('estado', $enlace->estado ?? 'activo');
@endphp

<x-app-layout :title="'Antena de '.$suscripcion->cliente->nombre">
    <a href="{{ route('clientes.show', $suscripcion->cliente) }}" class="inline-flex items-center gap-1 text-base font-semibold text-brand-500">
        ← Regresar sin guardar
    </a>
    <h1 class="mt-3 font-display text-2xl font-bold">🛰️ {{ $editando ? 'Editar antena e internet' : 'Datos de la antena' }}</h1>
    <p class="mt-1 text-base text-ink/70">{{ $suscripcion->cliente->nombre }} — {{ $suscripcion->plan->nombre }}</p>

    @if ($errors->any())
        <div class="mt-4 flex items-center gap-3 rounded-xl border-2 border-rose-300 bg-rose-50 px-4 py-3 text-base font-semibold text-rose-800">
            <x-icon name="alert" class="h-6 w-6" /> Revisa los campos marcados en rojo.
        </div>
    @endif

    <form method="POST" action="{{ route('suscripciones.enlace.update', $suscripcion) }}" class="mt-5 max-w-2xl space-y-5">
        @csrf
        @method('PUT')

        <section class="tarjeta-form">
            <h2 class="font-display text-lg font-bold">¿Cómo está su internet?</h2>
            <div class="grid gap-2.5 sm:grid-cols-3">
                @foreach (['activo' => ['Funcionando', 'wifi', 'text-emerald-600'], 'suspendido' => ['Suspendido', 'pause', 'text-amber-600'], 'falla' => ['En falla', 'alert', 'text-rose-600']] as $valor => [$texto, $icono, $color])
                    <label class="opcion-tarjeta">
                        <input type="radio" name="estado" value="{{ $valor }}" required @checked($estadoElegido === $valor) class="sr-only">
                        <x-icon :name="$icono" class="h-7 w-7 {{ $color }}" />
                        <span class="text-lg font-bold">{{ $texto }}</span>
                    </label>
                @endforeach
            </div>
        </section>

        <section class="tarjeta-form">
            <h2 class="font-display text-lg font-bold">Equipo</h2>
            <div>
                <label for="nombre" class="etiqueta">Nombre del enlace</label>
                <input id="nombre" name="nombre" value="{{ old('nombre', $enlace->nombre) }}" required placeholder="Ej. ENL-0231"
                       autocapitalize="characters" class="campo">
                @error('nombre') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="tipo_antena" class="etiqueta">Antena / equipo</label>
                    <input id="tipo_antena" name="tipo_antena" value="{{ old('tipo_antena', $enlace->tipo_antena) }}" placeholder="Ej. Ubiquiti LiteBeam AC" class="campo">
                </div>
                <div>
                    <label for="nodo" class="etiqueta">Torre / nodo</label>
                    <input id="nodo" name="nodo" value="{{ old('nodo', $enlace->nodo) }}" placeholder="Ej. Torre Centro" class="campo">
                </div>
            </div>
            <div>
                <label for="fecha_instalacion" class="etiqueta">¿Cuándo se instaló?</label>
                <input id="fecha_instalacion" type="date" name="fecha_instalacion" required
                       value="{{ old('fecha_instalacion', optional($enlace->fecha_instalacion)->format('Y-m-d')) }}" class="campo">
                @error('fecha_instalacion') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>
        </section>

        <section class="tarjeta-form">
            <h2 class="font-display text-lg font-bold">📍 Ubicación de la casa</h2>
            <button type="button" data-ubicacion
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-accent py-3.5 text-lg font-bold text-white shadow-md active:scale-[0.98]">
                📍 Usar mi ubicación actual
            </button>
            <p class="ayuda" data-ubicacion-estado>Tócalo estando en la casa del cliente y se llenan solos los datos.</p>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="latitud" class="etiqueta text-sm">Latitud</label>
                    <input id="latitud" name="latitud" value="{{ old('latitud', $enlace->latitud) }}" inputmode="decimal" class="campo font-mono text-base">
                </div>
                <div>
                    <label for="longitud" class="etiqueta text-sm">Longitud</label>
                    <input id="longitud" name="longitud" value="{{ old('longitud', $enlace->longitud) }}" inputmode="decimal" class="campo font-mono text-base">
                </div>
            </div>
        </section>

        <details class="tarjeta-form group" @if ($errors->hasAny(['ip_asignada', 'usuario_antena', 'contrasena_antena', 'mac_address']) || $enlace->ip_asignada || $enlace->usuario_antena) open @endif>
            <summary class="cursor-pointer list-none font-display text-lg font-bold">
                🔧 Datos técnicos <span class="text-base font-normal text-ink/60">(IP, usuario y contraseña, MAC, serie)</span>
                <span class="float-right text-brand-500 group-open:rotate-180">▾</span>
            </summary>
            <div class="mt-4 space-y-4">
                <div>
                    <label for="ip_asignada" class="etiqueta">IP asignada</label>
                    <input id="ip_asignada" name="ip_asignada" value="{{ old('ip_asignada', $enlace->ip_asignada) }}"
                           placeholder="10.10.4.23" inputmode="decimal" class="campo font-mono">
                    @error('ip_asignada') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="usuario_antena" class="etiqueta">👤 Usuario de la antena</label>
                        <input id="usuario_antena" name="usuario_antena" value="{{ old('usuario_antena', $enlace->usuario_antena) }}"
                               placeholder="Ej. ubnt" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" class="campo font-mono">
                        @error('usuario_antena') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="contrasena_antena" class="etiqueta">🔑 Contraseña de la antena</label>
                        <div class="relative">
                            <input id="contrasena_antena" type="password" name="contrasena_antena"
                                   value="{{ old('contrasena_antena', $enlace->contrasena_antena) }}"
                                   autocomplete="new-password" autocapitalize="none" autocorrect="off" spellcheck="false"
                                   class="campo pr-20 font-mono">
                            <button type="button" data-ver-contrasena="contrasena_antena"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg px-2 py-1.5 text-sm font-bold text-brand-500">Ver</button>
                        </div>
                        @error('contrasena_antena') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="ayuda">Para entrar a la configuración de la antena. La contraseña se guarda cifrada.</p>
                <div>
                    <label for="mac_address" class="etiqueta">MAC del equipo</label>
                    <input id="mac_address" name="mac_address" value="{{ old('mac_address', $enlace->mac_address) }}"
                           placeholder="AA:BB:CC:11:22:33" autocapitalize="characters" class="campo font-mono">
                    @error('mac_address') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="numero_serie" class="etiqueta">Número de serie</label>
                    <input id="numero_serie" name="numero_serie" value="{{ old('numero_serie', $enlace->numero_serie) }}" autocapitalize="characters" class="campo font-mono">
                </div>
            </div>
        </details>

        <x-barra-guardar>
            <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-4 text-xl font-bold text-white shadow-lg hover:bg-brand-600 active:scale-[0.98]">
                <x-icon name="check-circle" class="h-7 w-7" /> Guardar
            </button>
        </x-barra-guardar>
    </form>
</x-app-layout>
