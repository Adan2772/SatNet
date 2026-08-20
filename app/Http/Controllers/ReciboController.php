<?php

namespace App\Http\Controllers;

use App\Models\Recibo;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReciboController extends Controller
{
    public function show(Request $request, Recibo $recibo): Response
    {
        $recibo->load('pago.suscripcion.cliente', 'pago.suscripcion.plan');

        $pdf = Pdf::loadView('recibos.pdf', ['recibo' => $recibo]);

        return $request->boolean('descargar')
            ? $pdf->download($recibo->folio.'.pdf')
            : $pdf->stream($recibo->folio.'.pdf');
    }
}
