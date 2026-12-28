{{-- Círculo de color con las iniciales del cliente; el color siempre es el mismo para el mismo nombre. --}}
@props(['nombre', 'size' => 'md'])

@php
    $colores = ['bg-sky-500', 'bg-violet-500', 'bg-pink-500', 'bg-orange-500', 'bg-teal-500', 'bg-indigo-500', 'bg-lime-600', 'bg-fuchsia-500'];
    $color = $colores[crc32((string) $nombre) % count($colores)];
    $iniciales = collect(preg_split('/\s+/', trim((string) $nombre)))
        ->filter()->take(2)
        ->map(fn (string $p) => mb_strtoupper(mb_substr($p, 0, 1)))
        ->implode('');
    $tamano = ['sm' => 'h-10 w-10 text-base', 'md' => 'h-12 w-12 text-lg', 'lg' => 'h-16 w-16 text-2xl'][$size] ?? 'h-12 w-12 text-lg';
@endphp

<span aria-hidden="true" {{ $attributes->merge(['class' => "flex shrink-0 items-center justify-center rounded-full font-bold text-white {$tamano} {$color}"]) }}>
    {{ $iniciales }}
</span>
