<x-app-layout :title="'Cobrar'">
    <x-pasos :actual="1" />

    <h1 class="mt-4 font-display text-2xl font-bold">¿Quién te está pagando?</h1>
    <p class="mt-1 text-base text-ink/70">Toca el botón verde cuando te pague. Primero salen los que deben.</p>

    <a href="{{ route('avisos.index') }}"
       class="mt-3 flex items-center gap-3 rounded-2xl border-2 border-[#25d366] bg-[#e7f8ee] p-3 text-[#0d6b39] active:scale-[0.98]">
        <x-icon name="whatsapp" class="h-8 w-8" />
        <span class="flex-1">
            <span class="block text-base font-bold">Avisar a los que deben</span>
            <span class="block text-sm">Recordatorio por WhatsApp, uno por uno</span>
        </span>
        <x-icon name="chevron-right" class="h-6 w-6" />
    </a>

    <form method="GET" action="{{ route('cobrar') }}" class="mt-4 flex gap-2">
        <label class="relative flex-1">
            <span class="sr-only">Buscar cliente</span>
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-6 w-6 -translate-y-1/2 text-ink/40" />
            <input id="buscar-cobro" type="search" name="q" value="{{ $busqueda }}" placeholder="Escribe el nombre…"
                   data-placeholder="Escribe el nombre…" enterkeyhint="search" autocomplete="off"
                   class="campo pl-11 pr-14">
            <button type="button" data-voz="buscar-cobro" title="Buscar hablando" aria-label="Buscar hablando"
                    class="absolute right-2 top-1/2 hidden -translate-y-1/2 rounded-lg p-2 text-xl hover:bg-brand-50">🎤</button>
        </label>
        <button type="submit" class="rounded-xl bg-brand-50 px-4 text-base font-bold text-brand-700">Buscar</button>
    </form>
    @if ($busqueda !== '')
        <a href="{{ route('cobrar') }}" class="mt-2 inline-flex items-center gap-1 text-base font-semibold text-brand-500">
            <x-icon name="x" class="h-4 w-4" /> Quitar búsqueda "{{ $busqueda }}"
        </a>
    @endif

    @if ($suscripciones->isEmpty())
        <div class="mt-5 rounded-2xl border-2 border-dashed border-brand-200 bg-white px-4 py-12 text-center">
            <div class="text-5xl">🔍</div>
            <p class="mt-3 text-lg font-semibold">No encontramos a nadie</p>
            <p class="text-base text-ink/70">Revisa cómo se escribe el nombre.</p>
        </div>
    @else
        <ul class="mt-5 space-y-2.5">
            @foreach ($suscripciones as $suscripcion)
                @php
                    $borde = ['vencido' => 'border-l-rose-500', 'tolerancia' => 'border-l-amber-400', 'al_dia' => 'border-l-emerald-500'][$suscripcion->estado] ?? '';
                    $adeudados = $suscripcion->mesesAdeudados();
                @endphp
                <li class="rounded-2xl border border-l-8 border-brand-100 {{ $borde }} bg-white p-3.5 shadow-sm">
                    <a href="{{ route('cobrar.show', $suscripcion) }}" class="flex items-center gap-3">
                        <x-avatar :nombre="$suscripcion->cliente->nombre" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-lg font-bold leading-tight">{{ $suscripcion->cliente->nombre }}</span>
                            <span class="mt-1 flex flex-wrap items-center gap-2">
                                <x-pill :estado="$suscripcion->estado" />
                                <span class="text-sm text-ink/70">${{ number_format($suscripcion->plan->precio, fmod((float) $suscripcion->plan->precio, 1) == 0 ? 0 : 2) }} al mes</span>
                            </span>
                        </span>
                    </a>
                    <x-meses-debe :suscripcion="$suscripcion" :adeudados="$adeudados" class="mt-2.5" />
                    <x-boton-cobrar :suscripcion="$suscripcion" :adeudados="$adeudados" volver="cobrar" class="mt-2.5" />
                    <a href="{{ route('cobrar.show', $suscripcion) }}"
                       class="mt-1 block py-2 text-center text-base font-semibold text-brand-500">
                        {{ $adeudados->count() > 1 ? 'Pagó menos meses' : 'Pagó más de un mes' }}
                    </a>
                    <x-boton-avisar :suscripcion="$suscripcion" :adeudados="$adeudados" class="mt-1 border-t border-brand-100 pt-3" />
                </li>
            @endforeach
        </ul>
    @endif
</x-app-layout>
