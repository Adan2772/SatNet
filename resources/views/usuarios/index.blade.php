<x-app-layout :title="'Usuarios'">
    <div class="flex items-center justify-between gap-3">
        <h1 class="flex items-center gap-2 font-display text-2xl font-bold">
            <x-icon name="user-cog" class="h-7 w-7 text-brand-500" /> Usuarios
        </h1>
        <a href="{{ route('usuarios.create') }}"
           class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-brand-500 px-4 py-3 text-base font-bold text-white shadow-md hover:bg-brand-600 active:scale-95">
            <x-icon name="plus" class="h-5 w-5" /> Nuevo
        </a>
    </div>
    <p class="mt-1 text-base text-ink/70">Personas que pueden entrar al panel.</p>

    <ul class="mt-5 grid gap-3 md:grid-cols-2">
        @foreach ($usuarios as $usuario)
            <li class="rounded-2xl border border-brand-100 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-3">
                    <x-avatar :nombre="$usuario->name" />
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-2 text-lg font-bold leading-tight">
                            {{ $usuario->name }}
                            @if ($usuario->id === auth()->id())
                                <span class="rounded-full bg-accent-soft px-2.5 py-0.5 text-sm font-semibold text-brand-600">Tú</span>
                            @endif
                        </p>
                        <p class="truncate text-base text-ink/70">👤 {{ $usuario->usuario }}</p>
                        <p class="truncate text-sm text-ink/60">{{ $usuario->email ?: 'Sin correo (no recibe el resumen semanal)' }}</p>
                    </div>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2 border-t border-brand-100 pt-3">
                    <a href="{{ route('usuarios.edit', $usuario) }}"
                       class="flex items-center justify-center gap-1.5 rounded-xl bg-brand-50 py-2.5 text-base font-bold text-brand-700 hover:bg-brand-100">
                        ✏️ Editar
                    </a>
                    @if ($usuario->id !== auth()->id())
                        <form method="POST" action="{{ route('usuarios.destroy', $usuario) }}"
                              data-confirm="¿Eliminar a {{ $usuario->name }}?"
                              data-confirm-detalle="Ya no podrá entrar al panel."
                              data-confirm-ok="Sí, eliminar">
                            @csrf @method('DELETE')
                            <button class="flex w-full items-center justify-center gap-1.5 rounded-xl border-2 border-rose-200 py-2 text-base font-bold text-rose-600 hover:bg-rose-50">
                                🗑️ Eliminar
                            </button>
                        </form>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
</x-app-layout>
