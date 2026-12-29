<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Support\TarjetaBienvenida;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class BienvenidaController extends Controller
{
    /** Imagen PNG de bienvenida; con ?descargar=1 se baja como archivo. */
    public function show(Request $request, Cliente $cliente): Response
    {
        $cliente->load(['suscripciones.plan', 'suscripciones.enlace']);
        $suscripcion = $cliente->suscripcionActiva();

        abort_if($suscripcion === null, 404);

        $png = (new TarjetaBienvenida($suscripcion))->png();
        $archivo = 'bienvenida-'.(Str::slug($cliente->nombre) ?: $cliente->id).'.png';

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => ($request->boolean('descargar') ? 'attachment' : 'inline').'; filename="'.$archivo.'"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
