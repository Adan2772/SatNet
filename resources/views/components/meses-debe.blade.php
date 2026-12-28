{{-- "Debe 4 meses: sep · oct · nov · dic" o "Al día — le toca enero (15 ene)". --}}
@props(['suscripcion', 'adeudados' => null])

@php
    $adeudados ??= $suscripcion->mesesAdeudados();
    $cantidad = $adeudados->count();
    $cortos = $adeudados->map(fn ($mes) => \App\Models\Pago::mesCorto($mes));
    $lista = $cortos->count() > 6 ? $cortos->take(5)->implode(' · ').' … '.$cortos->last() : $cortos->implode(' · ');
@endphp

@if ($cantidad > 0)
    <p {{ $attributes->merge(['class' => 'text-base font-semibold text-rose-700']) }}>
        Debe {{ $cantidad === 1 ? '1 mes' : "{$cantidad} meses" }}: <span class="font-bold">{{ $lista }}</span>
    </p>
@else
    <p {{ $attributes->merge(['class' => 'text-base text-ink/70']) }}>
        Al día — le toca <strong>{{ $suscripcion->fecha_proximo_pago->translatedFormat('F') }}</strong>
        ({{ $suscripcion->fecha_proximo_pago->translatedFormat('d M') }})
    </p>
@endif
