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

        // Solo se incrustan las letras usadas: el PDF pesa ~30 KB en vez de ~900 KB (para WhatsApp).
        $pdf = Pdf::setOption('enable_font_subsetting', true)->loadView('recibos.pdf', ['recibo' => $recibo]);

        return $request->boolean('descargar')
            ? $pdf->download($recibo->folio.'.pdf')
            : $pdf->stream($recibo->folio.'.pdf');
    }
}
