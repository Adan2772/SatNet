{{-- Comparte la tarjeta de bienvenida (imagen) con el menú del teléfono para mandarla por WhatsApp.
     Si el navegador no puede compartir archivos, se descarga la imagen. --}}
@props(['cliente'])

@php
    $url = route('clientes.bienvenida', $cliente);
    $archivo = 'bienvenida-'.(\Illuminate\Support\Str::slug($cliente->nombre) ?: $cliente->id).'.png';
    $nombreCorto = \Illuminate\Support\Str::of($cliente->nombre)->trim()->explode(' ')->first();
@endphp

<div {{ $attributes }}>
    <a href="{{ $url }}?descargar=1" data-compartir-recibo data-archivo="{{ $archivo }}" data-tipo="image/png"
       data-titulo="Bienvenida a {{ config('app.name') }}"
       data-texto="¡Hola {{ $nombreCorto }}! Te damos la bienvenida a {{ config('app.name') }}. Aquí tienes los datos de tu servicio y tus fechas de pago."
       class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#25d366] py-3.5 text-lg font-bold text-white hover:bg-[#1fb857]">
        <x-icon name="whatsapp" class="h-6 w-6" /> <span data-compartir-texto>Mandar bienvenida por WhatsApp</span>
    </a>
    <a href="{{ $url }}" target="_blank" rel="noopener"
       class="mt-1 block py-2 text-center text-base font-semibold text-brand-500">🖼️ Ver la tarjeta de bienvenida</a>
</div>
