@php $editando = $usuario->exists; @endphp

<x-app-layout :title="$editando ? 'Editar usuario' : 'Nuevo usuario'">
    <a href="{{ route('usuarios.index') }}" class="inline-flex items-center gap-1 text-base font-semibold text-brand-500">
        ← Usuarios
    </a>
    <h1 class="mt-3 font-display text-2xl font-bold">{{ $editando ? 'Editar usuario' : 'Nuevo usuario' }}</h1>

    <form method="POST"
          action="{{ $editando ? route('usuarios.update', $usuario) : route('usuarios.store') }}"
          class="mt-5 max-w-lg space-y-5">
        @csrf
        @if ($editando) @method('PUT') @endif

        <div class="tarjeta-form">
            <div>
                <label for="name" class="etiqueta">Nombre de la persona</label>
                <input id="name" name="name" value="{{ old('name', $usuario->name) }}" required autocomplete="off"
                       placeholder="Ej. María López" class="campo">
                @error('name') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>

            <div>
                <label for="usuario" class="etiqueta">Usuario (con este entra)</label>
                <input id="usuario" name="usuario" value="{{ old('usuario', $usuario->usuario) }}" required
                       minlength="3" maxlength="30" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false"
                       placeholder="Ej. maria" class="campo">
                <p class="ayuda">Una sola palabra, sin espacios ni acentos. Ej. <strong>maria</strong> o <strong>juan.cobros</strong></p>
                @error('usuario') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>
        </div>

        <div class="tarjeta-form">
            <h2 class="font-display text-lg font-bold">🔢 {{ $editando ? 'Cambiar PIN' : 'PIN para entrar' }}</h2>
            @if ($editando)
                <p class="text-base text-ink/70">Déjalo vacío si no quieres cambiarlo.</p>
            @endif
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="pin" class="etiqueta">PIN (4 números)</label>
                    <input id="pin" type="password" name="pin" {{ $editando ? '' : 'required' }}
                           inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="new-password"
                           class="campo text-center font-mono text-2xl tracking-[0.5em]">
                </div>
                <div>
                    <label for="pin_confirmation" class="etiqueta">Repite el PIN</label>
                    <input id="pin_confirmation" type="password" name="pin_confirmation" {{ $editando ? '' : 'required' }}
                           inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="new-password"
                           class="campo text-center font-mono text-2xl tracking-[0.5em]">
                </div>
            </div>
            <p class="ayuda">No se permiten PIN fáciles como 1111 o 1234.</p>
            @error('pin') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
        </div>

        <div class="tarjeta-form">
            <div>
                <label for="email" class="etiqueta">Correo <span class="font-normal text-ink/60">(si quieres)</span></label>
                <input id="email" type="email" name="email" value="{{ old('email', $usuario->email) }}"
                       inputmode="email" autocapitalize="none" autocomplete="off" class="campo">
                <p class="ayuda">Solo sirve para recibir cada semana el resumen de cobros. No se usa para entrar.</p>
                @error('email') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>
        </div>

        <x-barra-guardar>
            <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-4 text-xl font-bold text-white shadow-lg hover:bg-brand-600 active:scale-[0.98]">
                <x-icon name="check-circle" class="h-7 w-7" /> {{ $editando ? 'Guardar cambios' : 'Crear usuario' }}
            </button>
        </x-barra-guardar>
    </form>
</x-app-layout>
