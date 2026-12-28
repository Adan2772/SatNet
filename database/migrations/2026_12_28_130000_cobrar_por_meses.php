<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cobro por meses completos.
 * - pagos.meses: fechas de corte (Y-m-d) de los meses que cubre el pago.
 * - pagos.estado_anterior: cómo estaba la suscripción antes del pago, para poder deshacerlo exacto.
 * - suscripciones.suspendida_desde: día en que se dio de baja al cliente; los meses desde ahí no se cobran.
 * - suscripciones.huecos: suspensiones ya terminadas que el cliente todavía no "alcanza" porque
 *   debe meses de antes: [{desde, reinicio}]. Al llegar a `desde`, el siguiente mes es `reinicio`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->json('meses')->nullable()->after('monto');
            $table->json('estado_anterior')->nullable()->after('notas');
        });

        Schema::table('suscripciones', function (Blueprint $table) {
            $table->date('suspendida_desde')->nullable()->after('activa');
            $table->json('huecos')->nullable()->after('suspendida_desde');
        });

        // Los pagos anteriores cubrían un mes cada uno: el más reciente es el mes anterior al
        // próximo pago, el que sigue es el de antes, y así hacia atrás.
        foreach (DB::table('suscripciones')->get() as $suscripcion) {
            $corte = $this->cicloAnterior(Carbon::parse($suscripcion->fecha_proximo_pago), (int) $suscripcion->dia_pago);

            $pagos = DB::table('pagos')->where('suscripcion_id', $suscripcion->id)
                ->orderByDesc('fecha_pago')->orderByDesc('id')->get(['id']);

            foreach ($pagos as $pago) {
                DB::table('pagos')->where('id', $pago->id)->update(['meses' => json_encode([$corte->toDateString()])]);
                $corte = $this->cicloAnterior($corte, (int) $suscripcion->dia_pago);
            }
        }

        // Clientes que ya estaban dados de baja: la suspensión empezó cuando se les dio de baja
        // (la última vez que se modificó su registro).
        $bajas = DB::table('clientes')->where('activo', false)->get(['id', 'updated_at']);

        foreach ($bajas as $cliente) {
            DB::table('suscripciones')->where('cliente_id', $cliente->id)->update([
                'suspendida_desde' => Carbon::parse($cliente->updated_at ?? now())->toDateString(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropColumn(['meses', 'estado_anterior']);
        });

        Schema::table('suscripciones', function (Blueprint $table) {
            $table->dropColumn(['suspendida_desde', 'huecos']);
        });
    }

    private function cicloAnterior(Carbon $fecha, int $diaPago): Carbon
    {
        $anterior = $fecha->copy()->subMonthNoOverflow();

        return $anterior->day(min($diaPago, $anterior->daysInMonth));
    }
};
