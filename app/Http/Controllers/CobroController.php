<?php

namespace App\Http\Controllers;

use App\Models\Suscripcion;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Cobro rápido desde el botón central del celular: 1) elegir al cliente, 2) confirmar monto y guardar.
 * El guardado lo hace PagoController@store; aquí solo se arman las dos pantallas.
 */
class CobroController extends Controller
{
    private const PRIORIDAD = ['vencido' => 0, 'tolerancia' => 1, 'al_dia' => 2];

    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q'));

        $suscripciones = Suscripcion::query()
            ->activas()
            ->with(['cliente', 'plan', 'ultimoAvisoWhatsapp'])
            ->when($busqueda !== '', fn ($query) => $query->whereHas('cliente', function ($q) use ($busqueda) {
                $q->where('nombre', 'like', "%{$busqueda}%")
                    ->orWhere('telefono', 'like', "%{$busqueda}%");
            }))
            ->get()
            ->sortBy(fn (Suscripcion $s) => [self::PRIORIDAD[$s->estado] ?? 3, $s->fecha_proximo_pago->timestamp])
            ->values();

        return view('cobrar.index', [
            'suscripciones' => $suscripciones,
            'busqueda' => $busqueda,
        ]);
    }

    public function show(Suscripcion $suscripcion): View
    {
        // A un cliente dado de baja solo se le pueden cobrar los meses que debía de antes de la baja.
        abort_unless($suscripcion->activa && $suscripcion->maximoMesesPorCobrar() > 0, 404);

        $suscripcion->load(['cliente', 'plan']);

        return view('cobrar.show', ['suscripcion' => $suscripcion]);
    }
}
