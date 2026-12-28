<?php

namespace App\Http\Controllers;

use App\Mail\ReciboPago;
use App\Models\Pago;
use App\Models\Recibo;
use App\Models\Suscripcion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function store(Request $request, Suscripcion $suscripcion): RedirectResponse
    {
        $datos = $request->validate([
            'monto' => ['required', 'numeric', 'min:0'],
            'fecha_pago' => ['required', 'date'],
            'notas' => ['nullable', 'string', 'max:255'],
        ]);

        $pago = $suscripcion->pagos()->create([
            'monto' => $datos['monto'],
            'fecha_pago' => $datos['fecha_pago'],
            'notas' => $datos['notas'] ?? null,
        ]);

        $recibo = Recibo::create([
            'pago_id' => $pago->id,
            'folio' => 'REC-'.now()->format('Ymd').'-'.str_pad((string) $pago->id, 4, '0', STR_PAD_LEFT),
        ]);

        $suscripcion->update([
            'fecha_proximo_pago' => Suscripcion::siguienteCiclo(
                $suscripcion->fecha_proximo_pago,
                $suscripcion->dia_pago,
            ),
        ]);

        $cliente = $suscripcion->cliente;

        if ($cliente->correo) {
            Mail::to($cliente->correo)->send(new ReciboPago($recibo));
            $recibo->update(['enviado_en' => now()]);
        }

        $monto = '$'.number_format((float) $pago->monto, 2);
        $siguiente = $suscripcion->fresh()->fecha_proximo_pago;

        // Desde el cobro rápido se regresa a la lista para seguir cobrando; si no, a la ficha del cliente.
        $destino = $request->input('volver') === 'cobrar'
            ? redirect()->route('cobrar')
            : redirect()->route('clientes.show', $cliente);

        return $destino
            ->with('status', $cliente->correo
                ? "Pago registrado y recibo {$recibo->folio} enviado."
                : "Pago registrado con el recibo {$recibo->folio}.")
            ->with('celebrar', [
                'monto' => $monto,
                'cliente' => $cliente->nombre,
                'folio' => $recibo->folio,
                'recibo_id' => $recibo->id,
                'cliente_id' => $cliente->id,
                'correo' => $cliente->correo,
                'siguiente' => $siguiente->translatedFormat('d \d\e F'),
                'whatsapp' => $cliente->whatsappUrl(
                    "Hola {$cliente->nombre}, recibimos tu pago de {$monto} (recibo {$recibo->folio}). "
                    ."Tu próximo pago es el {$siguiente->translatedFormat('d \d\e F')}. ¡Gracias por tu preferencia! — ".config('app.name')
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

    public function destroy(Suscripcion $suscripcion, Pago $pago): RedirectResponse
    {
        abort_unless($pago->suscripcion_id === $suscripcion->id, 404);

        $masReciente = $suscripcion->pagos()->orderByDesc('fecha_pago')->orderByDesc('id')->first();
        $esElMasReciente = $masReciente && $pago->id === $masReciente->id;

        if ($esElMasReciente) {
            $suscripcion->update([
                'fecha_proximo_pago' => Suscripcion::cicloAnterior(
                    $suscripcion->fecha_proximo_pago,
                    $suscripcion->dia_pago,
                ),
            ]);
        }

        $pago->delete();

        return redirect()
            ->route('clientes.show', $suscripcion->cliente)
            ->with('status', $esElMasReciente
                ? 'Pago anulado y próximo vencimiento restaurado.'
                : 'Pago y comprobante eliminados.');
    }
}
