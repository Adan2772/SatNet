<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class Suscripcion extends Model
{
    use HasFactory;

    protected $table = 'suscripciones';

    protected $fillable = [
        'cliente_id',
        'plan_id',
        'dia_pago',
        'fecha_proximo_pago',
        'activa',
        'suspendida_desde',
        'huecos',
    ];

    protected $casts = [
        'fecha_proximo_pago' => 'date',
        'activa' => 'boolean',
        'suspendida_desde' => 'date',
        'huecos' => 'array',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function recordatorios(): HasMany
    {
        return $this->hasMany(RecordatorioLog::class);
    }

    public function enlace(): HasOne
    {
        return $this->hasOne(Enlace::class);
    }

    /**
     * al_dia | tolerancia | vencido, calculado a partir de fecha_proximo_pago
     * y el periodo de tolerancia configurado — nunca se guarda en base de datos.
     */
    protected function estado(): Attribute
    {
        return Attribute::get(function (): string {
            $hoy = Carbon::today();
            $limiteTolerancia = $this->fecha_proximo_pago
                ->copy()
                ->addDays((int) config('satnet.tolerancia_dias'));

            if ($hoy->lt($this->fecha_proximo_pago)) {
                return 'al_dia';
            }

            return $hoy->lte($limiteTolerancia) ? 'tolerancia' : 'vencido';
        });
    }

    public function scopeActivas($query)
    {
        return $query->where('activa', true)
            ->whereHas('cliente', fn ($q) => $q->where('activo', true));
    }

    public function scopeConVencimientoHoy($query)
    {
        return $query->activas()->whereDate('fecha_proximo_pago', Carbon::today());
    }

    /**
     * Suscripciones que todavía están al día pero vencen dentro de los
     * próximos $dias — aviso anticipado, antes de entrar en tolerancia.
     */
    public function scopeProximasAVencer($query, int $dias)
    {
        $hoy = Carbon::today();

        return $query->activas()
            ->whereDate('fecha_proximo_pago', '>', $hoy)
            ->whereDate('fecha_proximo_pago', '<=', $hoy->copy()->addDays($dias));
    }

    public function avisosWhatsapp(): HasMany
    {
        return $this->hasMany(AvisoWhatsapp::class);
    }

    public function ultimoAvisoWhatsapp(): HasOne
    {
        return $this->hasOne(AvisoWhatsapp::class)->latestOfMany();
    }

    /**
     * Mensaje de WhatsApp para recordarle que su periodo ya terminó y cuánto debe.
     * Ej.: "Hola María, te saludamos de SATNET. Tu periodo de internet terminó el 15 de
     * noviembre y tienes 2 meses pendientes (noviembre a diciembre 2026), en total $700. …"
     *
     * @param  Collection<int, Carbon>|null  $adeudados
     */
    public function mensajeRecordatorio(?Collection $adeudados = null): string
    {
        $adeudados ??= $this->mesesAdeudados();
        $cantidad = max(1, $adeudados->count());
        $total = $cantidad * (float) $this->plan->precio;
        $monto = '$'.number_format($total, fmod($total, 1) == 0 ? 0 : 2);
        $meses = Pago::describirMeses($adeudados->isEmpty() ? [$this->fecha_proximo_pago] : $adeudados);
        $nombre = strtok(trim($this->cliente->nombre), ' ') ?: $this->cliente->nombre;
        $termino = ($adeudados->first() ?? $this->fecha_proximo_pago)->translatedFormat('j \d\e F');

        $deuda = $cantidad === 1
            ? "tienes 1 mes pendiente ({$meses}) de {$monto}"
            : "tienes {$cantidad} meses pendientes ({$meses}), en total {$monto}";

        return "Hola {$nombre}, te saludamos de ".config('app.name').". "
            ."Tu periodo de internet terminó el {$termino} y {$deuda}. "
            .'Puedes pagar cuando gustes; si ya pagaste, ignora este mensaje. ¡Gracias!';
    }

    /** Máximo de meses que se pueden cobrar en un solo pago. */
    public const MAX_MESES = 24;

    /**
     * Los próximos $cantidad meses por cobrar, empezando por fecha_proximo_pago (el mes más viejo
     * sin pagar) y saltando las suspensiones ya terminadas. Devuelve también cómo queda la
     * suscripción si se pagan todos esos meses.
     *
     * @return array{0: list<Carbon>, 1: array{fecha_proximo_pago: Carbon, dia_pago: int, huecos: ?array}}
     */
    public function recorrerMeses(int $cantidad): array
    {
        $corte = $this->fecha_proximo_pago->copy();
        $dia = (int) $this->dia_pago;
        $huecos = $this->huecos ?? [];
        $meses = [];

        for ($i = 0; $i < $cantidad; $i++) {
            $meses[] = $corte->copy();

            $corte = self::siguienteCiclo($corte, $dia);

            // Si el siguiente mes cae dentro de una suspensión, se brinca hasta el día en que se reactivó.
            while ($huecos !== [] && $corte->gte(Carbon::parse($huecos[0]['desde']))) {
                $corte = Carbon::parse($huecos[0]['reinicio']);
                $dia = $corte->day;
                array_shift($huecos);
            }
        }

        return [$meses, [
            'fecha_proximo_pago' => $corte,
            'dia_pago' => $dia,
            'huecos' => $huecos === [] ? null : array_values($huecos),
        ]];
    }

    /**
     * Meses que ya le tocaba pagar y no ha pagado (hasta hoy). Si está dado de baja,
     * solo cuentan los meses de antes de la baja.
     *
     * @return Collection<int, Carbon>
     */
    public function mesesAdeudados(): Collection
    {
        $hoy = Carbon::today();
        $suspension = $this->inicioSuspension();

        [$meses] = $this->recorrerMeses(self::MAX_MESES);

        return collect($meses)
            ->takeWhile(fn (Carbon $mes) => $mes->lte($hoy) && ($suspension === null || $mes->lt($suspension)))
            ->values();
    }

    /**
     * Cuántos meses se le pueden cobrar como máximo: si está dado de baja, solo lo que debía.
     */
    public function maximoMesesPorCobrar(): int
    {
        return $this->inicioSuspension() === null ? self::MAX_MESES : $this->mesesAdeudados()->count();
    }

    /** Desde cuándo está suspendido (dado de baja), o null si está activo. */
    public function inicioSuspension(): ?Carbon
    {
        if ($this->suspendida_desde !== null) {
            return $this->suspendida_desde;
        }

        return $this->cliente && ! $this->cliente->activo ? Carbon::today() : null;
    }

    /** Al dar de baja al cliente: desde hoy ya no se le cobran meses. */
    public function suspender(?Carbon $fecha = null): void
    {
        if ($this->suspendida_desde === null) {
            $this->update(['suspendida_desde' => ($fecha ?? Carbon::today())->toDateString()]);
        }
    }

    /**
     * Al reactivar: los meses de la suspensión no se cobran. Lo que debía de antes de la baja se
     * sigue debiendo y, después de eso, el pago mensual vuelve a contar desde el día de hoy.
     */
    public function reactivar(?Carbon $fecha = null): void
    {
        $hoy = ($fecha ?? Carbon::today())->copy()->startOfDay();
        $desde = $this->suspendida_desde;

        if ($desde === null) {
            return;
        }

        if ($this->fecha_proximo_pago->lt($desde) && $desde->lt($hoy)) {
            // Debe meses de antes de la baja: al terminar de pagarlos, el siguiente mes es hoy.
            $this->update([
                'suspendida_desde' => null,
                'huecos' => [...($this->huecos ?? []), ['desde' => $desde->toDateString(), 'reinicio' => $hoy->toDateString()]],
            ]);
        } elseif ($this->fecha_proximo_pago->lt($hoy)) {
            // No debía nada (o la baja y el regreso fueron el mismo día): empieza a contar desde hoy.
            $this->update([
                'suspendida_desde' => null,
                'huecos' => null,
                'dia_pago' => $this->fecha_proximo_pago->lt($desde) ? $this->dia_pago : $hoy->day,
                'fecha_proximo_pago' => $this->fecha_proximo_pago->lt($desde) ? $this->fecha_proximo_pago : $hoy,
            ]);
        } else {
            // Ya tenía pagado por adelantado hasta después de hoy: se respeta.
            $this->update(['suspendida_desde' => null, 'huecos' => null]);
        }
    }

    /**
     * Próxima fecha de pago para un día de corte (1-31) a partir de una fecha dada,
     * ajustando meses cortos (ej. día 31 en febrero) al último día del mes.
     */
    public static function calcularProximaFecha(int $diaPago, ?Carbon $desde = null): Carbon
    {
        $desde ??= Carbon::today();

        $fecha = $desde->copy()->day(min($diaPago, $desde->daysInMonth));

        if ($fecha->lt($desde)) {
            $fecha = $fecha->addMonthNoOverflow();
            $fecha->day(min($diaPago, $fecha->daysInMonth));
        }

        return $fecha;
    }

    /**
     * Fecha de pago del siguiente ciclo, anclada al día de corte original
     * (ej. si se paga el día 3, el próximo vencimiento sigue siendo el día 15).
     */
    public static function siguienteCiclo(Carbon $fechaActual, int $diaPago): Carbon
    {
        $siguiente = $fechaActual->copy()->addMonthNoOverflow();

        return $siguiente->day(min($diaPago, $siguiente->daysInMonth));
    }

    /**
     * Inverso de siguienteCiclo(): a qué fecha vuelve el vencimiento si se anula
     * el pago que lo adelantó un ciclo.
     */
    public static function cicloAnterior(Carbon $fechaActual, int $diaPago): Carbon
    {
        $anterior = $fechaActual->copy()->subMonthNoOverflow();

        return $anterior->day(min($diaPago, $anterior->daysInMonth));
    }
}
