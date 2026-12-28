<x-app-layout :title="'Ofertas'">
    <div class="flex items-center justify-between gap-3">
        <h1 class="flex items-center gap-2 font-display text-2xl font-bold">
            <x-icon name="wifi" class="h-7 w-7 text-brand-500" /> Ofertas de internet
        </h1>
        <a href="{{ route('planes.create') }}"
           class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-brand-500 px-4 py-3 text-base font-bold text-white shadow-md hover:bg-brand-600 active:scale-95">
            <x-icon name="plus" class="h-5 w-5" /> Nueva
        </a>
    </div>

    <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($planes as $plan)
            <a href="{{ route('planes.edit', $plan) }}"
               class="block rounded-2xl border border-brand-100 bg-white p-5 shadow-sm transition active:scale-[0.98] {{ $plan->activo ? '' : 'opacity-60' }}">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="font-display text-xl font-bold">{{ $plan->nombre }}</h2>
                        <p class="mt-0.5 flex items-center gap-1.5 text-base text-ink/70">
                            <x-icon name="wifi" class="h-4 w-4" /> {{ $plan->velocidad_mbps }} Mb
                        </p>
                    </div>
                    @unless ($plan->activo)
                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-sm font-semibold text-gray-700">No disponible</span>
                    @endunless
                </div>
                <p class="mt-3 text-3xl font-bold tabular-nums text-brand-600">
                    ${{ number_format($plan->precio, 2) }}<span class="text-base font-semibold text-ink/50"> al mes</span>
                </p>
                @if ($plan->descripcion)
                    <p class="mt-2 text-base text-ink/70">{{ $plan->descripcion }}</p>
                @endif
                <div class="mt-4 flex items-center justify-between border-t border-brand-100 pt-3 text-base">
                    <span class="flex items-center gap-1.5 text-ink/70">
                        <x-icon name="users" class="h-5 w-5" /> {{ $plan->suscripciones_count }} {{ $plan->suscripciones_count === 1 ? 'cliente' : 'clientes' }}
                    </span>
                    <span class="font-semibold text-brand-500">✏️ Editar</span>
                </div>
            </a>
        @empty
            <div class="col-span-full rounded-2xl border-2 border-dashed border-brand-200 bg-white px-4 py-12 text-center">
                <div class="text-5xl">📡</div>
                <p class="mt-3 text-lg font-semibold">Todavía no hay ofertas</p>
                <p class="text-base text-ink/70">Crea la primera con el botón "Nueva".</p>
            </div>
        @endforelse
    </div>
</x-app-layout>
