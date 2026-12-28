{{-- Tarjeta de cliente para pantallas de celular: nombre grande, estado con icono y botones de un toque. --}}
@props(['cliente', 'suscripcion' => null])

@php
    $colores = ['bg-sky-500', 'bg-violet-500', 'bg-pink-500', 'bg-orange-500', 'bg-teal-500', 'bg-indigo-500', 'bg-lime-600', 'bg-fuchsia-500'];
    $colorAvatar = $colores[crc32($cliente->nombre) % count($colores)];

    $estado = $suscripcion?->estado;
    $borde = match (true) {
        ! $cliente->activo => 'border-l-gray-300',
        $estado === 'vencido' => 'border-l-rose-500',
        $estado === 'tolerancia' => 'border-l-amber-400',
        $estado === 'al_dia' => 'border-l-emerald-500',
        default => 'border-l-brand-200',
    };

    $mensaje = $suscripcion && in_array($estado, ['tolerancia', 'vencido'])
        ? "Hola {$cliente->nombre}, te saludamos de ".config('app.name').". Te recordamos que tu pago de internet venció el "
            .$suscripcion->fecha_proximo_pago->translatedFormat('d \d\e F').". ¡Gracias!"
        : "Hola {$cliente->nombre}, te saludamos de ".config('app.name').'.';
    $whatsapp = $cliente->whatsappUrl($mensaje);
    $telefono = $cliente->telefonoDigitos();
@endphp

<div {{ $attributes->merge(['class' => "rounded-2xl border border-l-8 border-brand-100 {$borde} bg-white shadow-sm ".($cliente->activo ? '' : 'opacity-60')]) }}>
    <a href="{{ route('clientes.show', $cliente) }}" class="flex items-center gap-3 p-4 active:bg-brand-50">
        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-lg font-bold text-white {{ $colorAvatar }}">
            {{ $cliente->iniciales() }}
        </span>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-lg font-bold leading-tight">{{ $cliente->nombre }}</span>
            <span class="mt-0.5 block truncate text-base text-ink/70">{{ $suscripcion?->plan?->nombre ?? 'Sin plan' }}</span>
        </span>
        <x-icon name="chevron-right" class="h-6 w-6 text-ink/40" />
    </a>

    <div class="flex flex-wrap items-center gap-2 px-4 pb-3">
        @if (! $cliente->activo)
            <span class="inline-flex items-center gap-1.5 rounded-full border border-gray-300 bg-gray-100 px-2.5 py-1 text-sm font-semibold text-gray-700">
                <x-icon name="pause" class="h-4 w-4" /> Dado de baja
            </span>
        @elseif ($suscripcion)
            <x-pill :estado="$suscripcion->estado" />
            <span class="text-base text-ink/70">
                Paga el <strong class="text-ink">{{ $suscripcion->fecha_proximo_pago->translatedFormat('d \d\e M') }}</strong>
            </span>
        @endif
    </div>

    <div class="grid grid-cols-3 gap-2 border-t border-brand-100 p-3">
        <a href="{{ route('clientes.show', $cliente) }}#registrar-pago"
           class="flex flex-col items-center justify-center gap-1 rounded-xl bg-emerald-600 py-2.5 text-sm font-bold text-white active:bg-emerald-700">
            <x-icon name="cash" class="h-6 w-6" /> Cobrar
        </a>
        @if ($telefono)
            <a href="tel:{{ $telefono }}"
               class="flex flex-col items-center justify-center gap-1 rounded-xl bg-brand-50 py-2.5 text-sm font-bold text-brand-700 active:bg-brand-100">
                <x-icon name="phone" class="h-6 w-6" /> Llamar
            </a>
            <a href="{{ $whatsapp }}" target="_blank" rel="noopener"
               class="flex flex-col items-center justify-center gap-1 rounded-xl bg-[#e7f8ee] py-2.5 text-sm font-bold text-[#128c4a] active:bg-[#d2f2df]">
                <x-icon name="whatsapp" class="h-6 w-6" /> WhatsApp
            </a>
        @else
            <span class="col-span-2 flex items-center justify-center rounded-xl bg-gray-50 text-sm text-ink/50">Sin teléfono registrado</span>
        @endif
    </div>
</div>
