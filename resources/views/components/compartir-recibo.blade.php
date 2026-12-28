{{-- Botón que comparte el PDF del recibo con el menú del teléfono (WhatsApp, correo…).
     Si el navegador no puede compartir archivos, simplemente descarga el PDF. --}}
@props(['url', 'folio', 'texto' => 'Compartir recibo'])

<a href="{{ $url }}" data-compartir-recibo data-folio="{{ $folio }}"
   {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5']) }}>
    🧾 <span data-compartir-texto>{{ $texto }}</span>
</a>
