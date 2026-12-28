<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Pago extends Model
{
    protected $table = 'pagos';

    protected $fillable = [
        'suscripcion_id',
        'monto',
        'meses',
        'fecha_pago',
        'notas',
        'estado_anterior',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'meses' => 'array',
        'fecha_pago' => 'date',
        'estado_anterior' => 'array',
    ];

    public function suscripcion(): BelongsTo
    {
        return $this->belongsTo(Suscripcion::class);
    }

    public function recibo(): HasOne
    {
        return $this->hasOne(Recibo::class);
    }

    /** Ej. "septiembre a diciembre 2026"; vacío si el pago no tiene meses registrados. */
    protected function mesesTexto(): Attribute
    {
        return Attribute::get(fn (): string => self::describirMeses($this->meses ?? []));
    }

    /** Cuántos meses cubre el pago (los pagos viejos sin meses cuentan como uno). */
    protected function cantidadMeses(): Attribute
    {
        return Attribute::get(fn (): int => max(1, count($this->meses ?? [])));
    }

    /**
     * Texto corto con los meses: "enero 2027", "septiembre a diciembre 2026",
     * "noviembre 2026 a febrero 2027" o, si no son seguidos, "octubre 2026, diciembre 2026".
     *
     * @param  iterable<\DateTimeInterface|string>  $fechas
     */
    public static function describirMeses(iterable $fechas): string
    {
        $fechas = collect($fechas)->map(fn ($fecha) => Carbon::parse($fecha))->values();

        if ($fechas->isEmpty()) {
            return '';
        }

        $primero = $fechas->first();
        $ultimo = $fechas->last();

        if ($fechas->count() === 1) {
            return $primero->translatedFormat('F Y');
        }

        $indice = fn (Carbon $fecha) => $fecha->year * 12 + $fecha->month;
        $seguidos = $fechas->every(fn (Carbon $fecha, int $i) => $indice($fecha) === $indice($primero) + $i);

        if (! $seguidos) {
            return $fechas->map(fn (Carbon $fecha) => $fecha->translatedFormat('F Y'))->implode(', ');
        }

        return $primero->year === $ultimo->year
            ? $primero->translatedFormat('F').' a '.$ultimo->translatedFormat('F Y')
            : $primero->translatedFormat('F Y').' a '.$ultimo->translatedFormat('F Y');
    }

    /** "sep" — nombre corto del mes, sin punto. */
    public static function mesCorto(\DateTimeInterface $fecha): string
    {
        return rtrim(Carbon::parse($fecha)->translatedFormat('M'), '.');
    }
}
