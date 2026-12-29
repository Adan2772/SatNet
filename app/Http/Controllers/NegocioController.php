<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NegocioController extends Controller
{
    public function edit(): View
    {
        return view('negocio.form', ['negocio' => Ajuste::negocio()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre_negocio' => ['required', 'string', 'max:60'],
            'telefono_contacto' => ['nullable', 'string', 'max:30'],
            'formas_pago' => ['nullable', 'string', 'max:120'],
            'datos_transferencia' => ['nullable', 'string', 'max:200'],
            'lugar_pago' => ['nullable', 'string', 'max:120'],
            'aviso_suspension' => ['nullable', 'string', 'max:200'],
            'nota' => ['nullable', 'string', 'max:400'],
        ]);

        Ajuste::guardarNegocio($datos);

        return redirect()
            ->route('negocio.edit')
            ->with('status', 'Datos del negocio guardados.');
    }
}
