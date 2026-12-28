<?php

namespace App\Http\Controllers;

use App\Models\Suscripcion;
use Illuminate\View\View;

class CalendarioController extends Controller
{
    public function index(): View
    {
        $activas = Suscripcion::query()
            ->activas()
            ->with(['cliente', 'plan'])
            ->get();

        // Agenda para el celular: lo que hay que cobrar ya y en los próximos días, por fecha real de pago.
        $hoy = today();
        $porFecha = $activas->sortBy('fecha_proximo_pago');
        $agenda = [
            'atrasados' => $porFecha->filter(fn (Suscripcion $s) => $s->fecha_proximo_pago->lt($hoy)),
            'hoy' => $porFecha->filter(fn (Suscripcion $s) => $s->fecha_proximo_pago->isSameDay($hoy)),
            'semana' => $porFecha->filter(fn (Suscripcion $s) => $s->fecha_proximo_pago->gt($hoy)
                && $s->fecha_proximo_pago->lte($hoy->copy()->addDays(7))),
        ];

        $suscripciones = $activas
            ->groupBy('dia_pago')
            ->sortKeys();

        $grupos = [
            'Días 1–10' => $this->filtrarRango($suscripciones, 1, 10),
            'Días 11–20' => $this->filtrarRango($suscripciones, 11, 20),
            'Días 21–31' => $this->filtrarRango($suscripciones, 21, 31),
        ];

        return view('calendario.index', [
            'grupos' => $grupos,
            'agenda' => $agenda,
            'total' => $suscripciones->flatten()->count(),
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, Suscripcion>>  $porDia
     * @return \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, Suscripcion>>
     */
    private function filtrarRango($porDia, int $desde, int $hasta)
    {
        return $porDia->filter(fn ($_, int $dia) => $dia >= $desde && $dia <= $hasta);
    }
}
