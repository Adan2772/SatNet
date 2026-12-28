<x-app-layout :title="'Clientes'">
    <div class="flex items-center justify-between gap-3">
        <h1 class="flex items-center gap-2 font-display text-2xl font-bold">
            <x-icon name="users" class="h-7 w-7 text-brand-500" /> Clientes
        </h1>
        <a href="{{ route('clientes.create') }}"
           class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-3 text-base font-bold text-white shadow-md hover:bg-brand-600 active:scale-95">
            <x-icon name="plus" class="h-5 w-5" /> Nuevo cliente
        </a>
    </div>

    <form method="GET" action="{{ route('clientes.index') }}" class="mt-5 flex gap-2">
        @if ($estadoFiltro)
            <input type="hidden" name="estado" value="{{ $estadoFiltro }}">
        @endif
        <label class="relative flex-1 sm:max-w-md">
            <span class="sr-only">Buscar cliente</span>
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-6 w-6 -translate-y-1/2 text-ink/40" />
            <input id="buscar" type="search" name="q" value="{{ $busqueda }}" placeholder="Buscar nombre o teléfono…"
                   data-placeholder="Buscar nombre o teléfono…" enterkeyhint="search"
                   class="w-full rounded-xl border-2 border-brand-100 bg-white py-3 pl-11 pr-14 text-lg focus:border-brand-400 focus:outline-none focus:ring-4 focus:ring-brand-100">
            <button type="button" data-voz="buscar" title="Buscar hablando" aria-label="Buscar hablando"
                    class="absolute right-2 top-1/2 hidden -translate-y-1/2 rounded-lg p-2 text-brand-500 hover:bg-brand-50">
                🎤
            </button>
        </label>
        <button type="submit" class="rounded-xl bg-brand-50 px-4 text-base font-bold text-brand-700 hover:bg-brand-100">Buscar</button>
    </form>
    @if ($busqueda !== '')
        <a href="{{ route('clientes.index', $estadoFiltro ? ['estado' => $estadoFiltro] : []) }}"
           class="mt-2 inline-flex items-center gap-1 text-base font-semibold text-brand-500">
            <x-icon name="x" class="h-4 w-4" /> Quitar búsqueda "{{ $busqueda }}"
        </a>
    @endif

    @php
        $filtros = [
            '' => ['label' => 'Todos', 'icon' => 'users', 'activo' => 'bg-brand-500 border-brand-500 text-white'],
            'al_dia' => ['label' => 'Al día', 'icon' => 'check-circle', 'activo' => 'bg-emerald-600 border-emerald-600 text-white'],
            'tolerancia' => ['label' => 'Por pagar', 'icon' => 'clock', 'activo' => 'bg-amber-500 border-amber-500 text-white'],
            'vencido' => ['label' => 'Atrasados', 'icon' => 'alert', 'activo' => 'bg-rose-600 border-rose-600 text-white'],
        ];
    @endphp
    <div class="-mx-4 mt-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
        @foreach ($filtros as $valor => $filtro)
            @php $seleccionado = $estadoFiltro === $valor || (! $estadoFiltro && ! $valor); @endphp
            <a href="{{ route('clientes.index', array_filter(['estado' => $valor ?: null, 'q' => $busqueda ?: null])) }}"
               class="inline-flex shrink-0 items-center gap-1.5 rounded-full border-2 px-4 py-2 text-base font-semibold {{ $seleccionado ? $filtro['activo'] : 'border-brand-100 bg-white text-ink/70 hover:bg-brand-50' }}">
                <x-icon :name="$filtro['icon']" class="h-5 w-5" /> {{ $filtro['label'] }}
            </a>
        @endforeach
    </div>

    @if ($clientes->isEmpty())
        <div class="mt-5 rounded-2xl border-2 border-dashed border-brand-200 bg-white px-4 py-12 text-center">
            <div class="text-5xl">🔍</div>
            <p class="mt-3 text-lg font-semibold">No encontramos clientes</p>
            <p class="text-base text-ink/70">Prueba con otro nombre o toca "Todos".</p>
        </div>
    @else
        {{-- Celular: tarjetas con botones grandes --}}
        <div class="mt-5 grid gap-3 md:hidden">
            @foreach ($clientes as $cliente)
                <x-cliente-card id="cliente-{{ $cliente->id }}" class="scroll-mt-20" :cliente="$cliente" :suscripcion="$cliente->suscripcionActiva()" />
            @endforeach
        </div>

        {{-- Computadora: tabla --}}
        <div class="mt-5 hidden overflow-hidden rounded-2xl border border-brand-100 bg-white md:block">
            <table class="w-full text-base">
                <thead class="border-b border-brand-100 bg-brand-50/60 text-left text-sm font-semibold text-ink/70">
                    <tr>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3">Cliente</th>
                        <th class="px-4 py-3">Plan</th>
                        <th class="px-4 py-3 text-right">Próximo pago</th>
                        <th class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-100">
                    @foreach ($clientes as $cliente)
                        @php $suscripcion = $cliente->suscripcionActiva(); @endphp
                        <tr class="cursor-pointer hover:bg-brand-50/50 {{ $cliente->activo ? '' : 'opacity-50' }}" onclick="window.location='{{ route('clientes.show', $cliente) }}'">
                            <td class="px-4 py-3">
                                @if (! $cliente->activo)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-gray-300 bg-gray-100 px-2.5 py-1 text-sm font-semibold text-gray-700">
                                        <x-icon name="pause" class="h-4 w-4" /> Dado de baja
                                    </span>
                                @elseif ($suscripcion)
                                    <x-pill :estado="$suscripcion->estado" />
                                @else
                                    <span class="text-sm text-ink/50">sin plan</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-semibold">{{ $cliente->nombre }}</td>
                            <td class="px-4 py-3 text-ink/70">{{ $suscripcion?->plan?->nombre ?? '—' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-ink/70">
                                {{ $suscripcion?->fecha_proximo_pago?->translatedFormat('d M Y') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-1.5" onclick="event.stopPropagation()">
                                    @if ($cliente->telefonoDigitos())
                                        <a href="{{ $cliente->whatsappUrl() }}" target="_blank" rel="noopener" title="WhatsApp"
                                           class="rounded-lg bg-[#e7f8ee] p-2 text-[#128c4a] hover:bg-[#d2f2df]"><x-icon name="whatsapp" /></a>
                                    @endif
                                    <a href="{{ $suscripcion && $cliente->activo ? route('cobrar.show', $suscripcion) : route('clientes.show', $cliente).'#registrar-pago' }}" title="Cobrar"
                                       class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-bold text-white hover:bg-emerald-700">
                                        <x-icon name="cash" class="h-4 w-4" /> Cobrar
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="mt-4 text-center text-base text-ink/60">Mostrando {{ $clientes->count() }} de {{ $total }} clientes</p>
        @if ($siguientePagina)
            <a href="{{ route('clientes.index', array_filter(['estado' => $estadoFiltro, 'q' => $busqueda ?: null, 'pagina' => $siguientePagina])) }}#cliente-{{ $clientes->last()->id }}"
               class="mt-3 flex w-full items-center justify-center gap-2 rounded-xl border-2 border-brand-200 bg-white py-3.5 text-lg font-bold text-brand-700 hover:bg-brand-50">
                Ver más clientes ↓
            </a>
        @endif
    @endif
</x-app-layout>
