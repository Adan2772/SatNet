{{-- Encabezado de los correos. El logo va incrustado (no como enlace) para que se vea aunque bloqueen imágenes externas. --}}
<img src="{{ isset($message) ? $message->embed(public_path('images/correo-logo.png')) : asset('images/correo-logo.png') }}"
     alt="{{ config('app.name') }}" width="48" height="48" style="display:inline-block; width:48px; height:48px; border:0; vertical-align:middle;">
<span style="font-weight:bold; font-size:18px; margin-left:8px; vertical-align:middle;">{{ config('app.name') }}</span>
