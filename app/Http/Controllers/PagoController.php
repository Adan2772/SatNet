<?php

namespace App\Http\Controllers;

use App\Mail\ReciboPago;
use App\Models\Pago;
use App\Models\Recibo;
use App\Models\Suscripcion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class PagoController extends Controller
{
    public function edit(Suscripcion $suscripcion, Pago $pago): View
    {
        abort_unless($pago->suscripcion_id === $suscripcion->id, 404);

        return view('pagos.edit', [
            'suscripcion' => $suscripcion,
            'pago' => $pago,
        ]);
    }

    /**
     * Se cobran meses completos: el monto es (meses × precio del plan) y se cubren
     * primero los meses más viejos que debe.
     */
    public function store(Request $request, Suscripcion $suscripcion): RedirectResponse
    {
        $datos = $request->validate([
            'meses' => ['nullable', 'integer', 'min:1', 'max:'.Suscripcion::MAX_MESES],
            'fecha_pago' => ['nullable', 'date'],
            'notas' => ['nullable', 'string', 'max:255'],
        ], [
            'meses.min' => 'Elige al menos un mes.',
            'meses.max' => 'Se pueden cobrar hasta '.Suscripcion::MAX_MESES.' meses en un solo pago.',
        ]);

        $cliente = $suscripcion->cliente;
        $maximo = $suscripcion->maximoMesesPorCobrar();

        if ($maximo === 0) {
            return back()->with('error', "{$cliente->nombre} está dado de baja y no debe meses. Reactívalo para volver a cobrarle.");
        }

        $cantidad = min((int) ($datos['meses'] ?? 1), $maximo);
        $precio = (float) $suscripcion->plan->precio;

        [$meses, $despues] = $suscripcion->recorrerMeses($cantidad);

        [$pago, $recibo] = DB::transaction(function () use ($suscripcion, $datos, $cantidad, $precio, $meses, $despues) {
            $pago = $suscripcion->pagos()->create([
                'monto' => $cantidad * $precio,
                'meses' => array_map(fn ($mes) => $mes->toDateString(), $meses),
                'fecha_pago' => $datos['fecha_pago'] ?? now()->toDateString(),
                'notas' => $datos['notas'] ?? null,
                // Para que "Deshacer" o "Anular" dejen la suscripción exactamente como estaba.
                'estado_anterior' => [
                    'fecha_proximo_pago' => $suscripcion->fecha_proximo_pago->toDateString(),
                    'dia_pago' => $suscripcion->dia_pago,
                    'huecos' => $suscripcion->huecos,
                ],
            ]);

            $recibo = Recibo::create([
                'pago_id' => $pago->id,
                'folio' => 'REC-'.now()->format('Ymd').'-'.str_pad((string) $pago->id, 4, '0', STR_PAD_LEFT),
            ]);

            $suscripcion->update([
                'fecha_proximo_pago' => $despues['fecha_proximo_pago'],
                'dia_pago' => $despues['dia_pago'],
                'huecos' => $despues['huecos'],
            ]);

            return [$pago, $recibo];
        });

        if ($cliente->correo) {
            Mail::to($cliente->correo)->send(new ReciboPago($recibo));
            $recibo->update(['enviado_en' => now()]);
        }

        $monto = '$'.number_format((float) $pago->monto, 2);
        $mesesTexto = $pago->meses_texto;
        $siguiente = $suscripcion->fresh()->fecha_proximo_pago->translatedFormat('d \d\e F');
        $volver = $request->input('volver') === 'cobrar' ? 'cobrar' : null;

        // Desde el cobro rápido se regresa a la lista para seguir cobrando; si no, a la ficha del cliente.
        $destino = $volver === 'cobrar'
            ? redirect()->route('cobrar')
            : redirect()->route('clientes.show', $cliente);

        return $destino
            ->with('status', $cliente->correo
                ? "Pago registrado y recibo {$recibo->folio} enviado."
                : "Pago registrado con el recibo {$recibo->folio}.")
            ->with('celebrar', [
                'monto' => $monto,
                'cliente' => $cliente->nombre,
                'meses' => $mesesTexto,
                'cantidad_meses' => $cantidad,
                'folio' => $recibo->folio,
                'recibo_id' => $recibo->id,
                'cliente_id' => $cliente->id,
                'suscripcion_id' => $suscripcion->id,
                'pago_id' => $pago->id,
                'volver' => $volver,
                'correo' => $cliente->correo,
                'siguiente' => $siguiente,
                'whatsapp' => $cliente->whatsappUrl(
                    "Hola {$cliente->nombre}, recibimos tu pago de {$monto} por ".($cantidad === 1 ? 'el mes de ' : 'los meses de ')
                    ."{$mesesTexto} (recibo {$recibo->folio}). Tu próximo pago es el {$siguiente}. ¡Gracias por tu preferencia! — ".config('app.name')
                ),
            ]);
    }

    public function update(Request $request, Suscripcion $suscripcion, Pago $pago): RedirectResponse
    {
        abort_unless($pago->suscripcion_id === $suscripcion->id, 404);

        $datos = $request->validate([
            'monto' => ['required', 'numeric', 'min:0'],
            'fecha_pago' => ['required', 'date'],
            'notas' => ['nullable', 'string', 'max:255'],
        ]);

        $pago->update($datos);

        return redirect()
            ->route('clientes.show', $suscripcion->cliente)
            ->with('status', 'Pago actualizado correctamente.');
    }

    public function destroy(Request $request, Suscripcion $suscripcion, Pago $pago): RedirectResponse
    {
        abort_unless($pago->suscripcion_id === $suscripcion->id, 404);

        $masReciente = $suscripcion->pagos()->orderByDesc('fecha_pago')->orderByDesc('id')->first();
        $esElMasReciente = $masReciente && $pago->id === $masReciente->id;

        if ($esElMasReciente) {
            $suscripcion->update($pago->estado_anterior
                ? [
                    'fecha_proximo_pago' => $pago->estado_anterior['fecha_proximo_pago'],
                    'dia_pago' => $pago->estado_anterior['dia_pago'],
                    'huecos' => $pago->estado_anterior['huecos'],
                ]
                : [
                    'fecha_proximo_pago' => Suscripcion::cicloAnterior(
                        $suscripcion->fecha_proximo_pago,
                        $suscripcion->dia_pago,
                    ),
                ]);
        }

        $pago->delete();

        $destino = $request->input('volver') === 'cobrar'
            ? redirect()->route('cobrar')
            : redirect()->route('clientes.show', $suscripcion->cliente);

        return $destino->with('status', $esElMasReciente
            ? 'Pago anulado. '.$suscripcion->cliente->nombre.' vuelve a deber lo mismo que antes.'
            : 'Pago y comprobante eliminados.');
    }
}
