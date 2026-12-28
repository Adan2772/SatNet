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
                <label for="name" class="etiqueta">Nombre</label>
                <input id="name" name="name" value="{{ old('name', $usuario->name) }}" required autocomplete="name" class="campo">
                @error('name') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="etiqueta">Correo (con este entra)</label>
                <input id="email" type="email" name="email" value="{{ old('email', $usuario->email) }}" required
                       inputmode="email" autocapitalize="none" autocomplete="off" class="campo">
                @error('email') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="etiqueta">{{ $editando ? 'Nueva contraseña (si la quieres cambiar)' : 'Contraseña' }}</label>
                <div class="relative">
                    <input id="password" type="password" name="password" {{ $editando ? '' : 'required' }} autocomplete="new-password" class="campo pr-16">
                    <button type="button" data-ver-contrasena="password"
                            class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg px-2 py-1.5 text-sm font-bold text-brand-500">Ver</button>
                </div>
                @error('password') <p class="error-campo"><x-icon name="alert" class="h-5 w-5" /> {{ $message }}</p> @enderror
                @if ($editando)
                    <p class="ayuda">Déjala en blanco para no cambiarla.</p>
                @endif
            </div>

            <div>
                <label for="password_confirmation" class="etiqueta">Escribe la contraseña otra vez</label>
                <input id="password_confirmation" type="password" name="password_confirmation" {{ $editando ? '' : 'required' }}
                       autocomplete="new-password" class="campo">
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
