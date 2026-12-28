{{-- Indicador "Paso 1 de 2" del cobro rápido --}}
@props(['actual' => 1])

@php $pasos = [1 => 'Elegir cliente', 2 => 'Guardar pago']; @endphp

<ol class="flex items-center gap-2" aria-label="Pasos para cobrar">
    @foreach ($pasos as $numero => $nombre)
        <li class="flex flex-1 items-center gap-2 rounded-full px-3 py-1.5 text-sm font-bold
                   {{ $numero === $actual ? 'bg-brand-500 text-white' : ($numero < $actual ? 'bg-emerald-100 text-emerald-800' : 'bg-white text-ink/50 border border-brand-100') }}"
            @if ($numero === $actual) aria-current="step" @endif>
            <span class="flex h-6 w-6 items-center justify-center rounded-full {{ $numero === $actual ? 'bg-white text-brand-600' : 'bg-current/10' }}">
                {{ $numero < $actual ? '✓' : $numero }}
            </span>
            {{ $nombre }}
        </li>
    @endforeach
</ol>
