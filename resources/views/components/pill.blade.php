@props(['estado', 'size' => 'md'])

@php
    $estilos = [
        'al_dia' => ['label' => 'Al día', 'icon' => 'check-circle', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-300'],
        'tolerancia' => ['label' => 'Por pagar', 'icon' => 'clock', 'class' => 'bg-amber-100 text-amber-800 border-amber-300'],
        'vencido' => ['label' => 'Atrasado', 'icon' => 'alert', 'class' => 'bg-rose-100 text-rose-800 border-rose-300'],
        'activo' => ['label' => 'Activo', 'icon' => 'wifi', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-300'],
        'suspendido' => ['label' => 'Suspendido', 'icon' => 'pause', 'class' => 'bg-amber-100 text-amber-800 border-amber-300'],
        'falla' => ['label' => 'En falla', 'icon' => 'alert', 'class' => 'bg-rose-100 text-rose-800 border-rose-300'],
    ][$estado] ?? ['label' => $estado, 'icon' => null, 'class' => 'bg-gray-100 text-gray-700 border-gray-300'];

    $tamano = $size === 'lg' ? 'px-3 py-1.5 text-base' : 'px-2.5 py-1 text-sm';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border font-semibold {$tamano} {$estilos['class']}"]) }}>
    @if ($estilos['icon'])
        <x-icon :name="$estilos['icon']" class="{{ $size === 'lg' ? 'h-5 w-5' : 'h-4 w-4' }}" />
    @endif
    {{ $estilos['label'] }}
</span>
