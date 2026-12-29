<?php

namespace App\Http\Controllers;

use App\Models\Suscripcion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Recordatorios de pago por WhatsApp. El panel no manda los mensajes: arma el texto y abre
 * WhatsApp en el teléfono del operador, que solo toca "enviar". Aquí se lleva la lista de a
 * quién avisar y se anota a quién ya se le avisó.
 */
class AvisoWhatsappController extends Controller
{
    public function index(): View
    {
        $pendientes = Suscripcion::query()
            ->activas()
            ->with(['cliente', 'plan', 'ultimoAvisoWhatsapp'])
            ->get()
            ->map(fn (Suscripcion $suscripcion) => [
                'suscripcion' => $suscripcion,
                'adeudados' => $suscripcion->mesesAdeudados(),
            ])
            ->filter(fn (array $fila) => $fila['adeudados']->isNotEmpty())
            // Primero los que faltan por avisar hoy y tienen WhatsApp; luego los que deben más meses.
            ->sortBy(fn (array $fila) => [
                $fila['suscripcion']->cliente->whatsappUrl() === null ? 1 : 0,
                $fila['suscripcion']->ultimoAvisoWhatsapp?->esDeHoy() ? 1 : 0,
                -$fila['adeudados']->count(),
                $fila['suscripcion']->fecha_proximo_pago->timestamp,
            ])
            ->values();

        return view('avisos.index', [
            'pendientes' => $pendientes,
            'avisadosHoy' => $pendientes->filter(fn (array $fila) => $fila['suscripcion']->ultimoAvisoWhatsapp?->esDeHoy())->count(),
        ]);
    }

    /** Se llama al tocar "Avisar por WhatsApp" (en segundo plano, mientras se abre WhatsApp). */
    public function store(Request $request, Suscripcion $suscripcion): JsonResponse|RedirectResponse
    {
        $adeudados = $suscripcion->mesesAdeudados();

        $aviso = $suscripcion->avisosWhatsapp()->create([
            'user_id' => $request->user()?->id,
            'meses' => max(1, $adeudados->count()),
            'monto' => max(1, $adeudados->count()) * (float) $suscripcion->plan->precio,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['estado' => $aviso->cuando]);
        }

        return back()->with('status', 'Aviso anotado para '.$suscripcion->cliente->nombre.'.');
    }
}
