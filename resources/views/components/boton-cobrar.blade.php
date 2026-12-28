{{-- Cobro de un toque: cobra todo lo que debe (o el mes que sigue, si está al día) después de confirmar. --}}
@props(['suscripcion', 'adeudados' => null, 'volver' => null])

@php
    $adeudados ??= $suscripcion->mesesAdeudados();
    $cantidad = max(1, $adeudados->count());
    $meses = $adeudados->isEmpty() ? $suscripcion->recorrerMeses(1)[0] : $adeudados->all();
    $precio = (float) $suscripcion->plan->precio;
    $dinero = fn (float $valor) => '$'.number_format($valor, fmod($valor, 1) == 0 ? 0 : 2);
    $total = $dinero($cantidad * $precio);
    $textoMeses = \App\Models\Pago::describirMeses($meses);
    $etiqueta = $cantidad === 1
        ? 'Pagó '.$meses[0]->translatedFormat('F')
        : "Pagó los {$cantidad} meses";
    $nombre = $suscripcion->cliente->nombre;
@endphp

<form method="POST" action="{{ route('suscripciones.pagos.store', $suscripcion) }}"
      data-confirm="¿{{ $nombre }} pagó {{ $textoMeses }}?"
      data-confirm-detalle="{{ $cantidad === 1 ? "Total: {$total}" : "Total: {$total} ({$cantidad} meses × {$dinero($precio)})" }}. Se genera su recibo."
      data-confirm-ok="Sí, cobrar {{ $total }}"
      data-confirm-tono="exito">
    @csrf
    <input type="hidden" name="meses" value="{{ $cantidad }}">
    <input type="hidden" name="fecha_pago" value="{{ now()->toDateString() }}">
    @if ($volver)
        <input type="hidden" name="volver" value="{{ $volver }}">
    @endif
    <button type="submit" {{ $attributes->merge(['class' => 'flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3.5 text-lg font-bold text-white shadow-md shadow-emerald-600/25 hover:bg-emerald-700 active:scale-[0.98]']) }}>
        <x-icon name="check-circle" class="h-6 w-6 shrink-0" />
        <span>{{ $etiqueta }} · <span class="tabular-nums">{{ $total }}</span></span>
    </button>
</form>
