<?php

namespace Tests\Feature;

use App\Models\Pago;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CobroPorMesesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Carbon::setTestNow('2026-12-28 10:00:00');
        $this->actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** Cliente con plan de $250 que no paga desde el 15 de septiembre. */
    private function clienteQueDebeDesdeSeptiembre(): Suscripcion
    {
        return Suscripcion::factory()->create([
            'plan_id' => Plan::factory()->create(['precio' => 250]),
            'dia_pago' => 15,
            'fecha_proximo_pago' => '2026-09-15',
        ]);
    }

    private function fechas($meses): array
    {
        return collect($meses)->map(fn ($mes) => Carbon::parse($mes)->toDateString())->all();
    }

    public function test_cuenta_los_meses_que_debe(): void
    {
        $suscripcion = $this->clienteQueDebeDesdeSeptiembre();

        $this->assertSame(
            ['2026-09-15', '2026-10-15', '2026-11-15', '2026-12-15'],
            $this->fechas($suscripcion->mesesAdeudados()),
        );
    }

    public function test_pagar_los_cuatro_meses_en_un_solo_pago(): void
    {
        $suscripcion = $this->clienteQueDebeDesdeSeptiembre();

        $this->post(route('suscripciones.pagos.store', $suscripcion), ['meses' => 4])
            ->assertSessionHas('celebrar', fn ($c) => $c['meses'] === 'septiembre a diciembre 2026' && $c['monto'] === '$1,000.00');

        $pago = $suscripcion->pagos()->sole();
        $this->assertSame('1000.00', $pago->monto);
        $this->assertSame(['2026-09-15', '2026-10-15', '2026-11-15', '2026-12-15'], $pago->meses);
        $this->assertSame('2026-12-28', $pago->fecha_pago->toDateString());
        $this->assertSame('2027-01-15', $suscripcion->fresh()->fecha_proximo_pago->toDateString());
        $this->assertCount(0, $suscripcion->fresh()->mesesAdeudados());
    }

    public function test_si_paga_menos_meses_se_cubren_primero_los_mas_viejos(): void
    {
        $suscripcion = $this->clienteQueDebeDesdeSeptiembre();

        $this->post(route('suscripciones.pagos.store', $suscripcion), ['meses' => 2]);

        $this->assertSame(['2026-09-15', '2026-10-15'], $suscripcion->pagos()->sole()->meses);
        $this->assertSame('500.00', $suscripcion->pagos()->sole()->monto);
        $this->assertSame(['2026-11-15', '2026-12-15'], $this->fechas($suscripcion->fresh()->mesesAdeudados()));
    }

    public function test_el_monto_siempre_es_meses_por_precio_aunque_manden_otro(): void
    {
        $suscripcion = $this->clienteQueDebeDesdeSeptiembre();

        $this->post(route('suscripciones.pagos.store', $suscripcion), ['meses' => 1, 'monto' => 9]);

        $this->assertSame('250.00', $suscripcion->pagos()->sole()->monto);
    }

    public function test_un_cliente_al_dia_puede_adelantar_meses(): void
    {
        $suscripcion = Suscripcion::factory()->create([
            'dia_pago' => 10,
            'fecha_proximo_pago' => '2027-01-10',
        ]);

        $this->assertCount(0, $suscripcion->mesesAdeudados());

        $this->post(route('suscripciones.pagos.store', $suscripcion), ['meses' => 3]);

        $this->assertSame(['2027-01-10', '2027-02-10', '2027-03-10'], $suscripcion->pagos()->sole()->meses);
        $this->assertSame('2027-04-10', $suscripcion->fresh()->fecha_proximo_pago->toDateString());
    }

    public function test_deshacer_deja_todo_como_estaba(): void
    {
        $suscripcion = $this->clienteQueDebeDesdeSeptiembre();

        $this->post(route('suscripciones.pagos.store', $suscripcion), ['meses' => 4, 'volver' => 'cobrar']);
        $pago = $suscripcion->pagos()->sole();

        $this->delete(route('suscripciones.pagos.destroy', [$suscripcion, $pago]), ['volver' => 'cobrar'])
            ->assertRedirect(route('cobrar'));

        $this->assertSame(0, $suscripcion->pagos()->count());
        $this->assertSame('2026-09-15', $suscripcion->fresh()->fecha_proximo_pago->toDateString());
        $this->assertCount(4, $suscripcion->fresh()->mesesAdeudados());
    }

    public function test_no_se_cobran_los_meses_que_estuvo_dado_de_baja(): void
    {
        // Debe septiembre y octubre; se le da de baja el 20 de octubre.
        Carbon::setTestNow('2026-10-20 10:00:00');
        $suscripcion = $this->clienteQueDebeDesdeSeptiembre();
        $this->post(route('clientes.toggle-activo', $suscripcion->cliente));

        // Estando de baja, solo debe lo de antes de la baja aunque pase el tiempo.
        Carbon::setTestNow('2026-12-28 10:00:00');
        $this->assertSame(['2026-09-15', '2026-10-15'], $this->fechas($suscripcion->fresh()->mesesAdeudados()));

        // Se reactiva el 28 de diciembre: noviembre y diciembre no se cobran.
        $this->post(route('clientes.toggle-activo', $suscripcion->cliente));
        $suscripcion->refresh();
        $this->assertSame(['2026-09-15', '2026-10-15', '2026-12-28'], $this->fechas($suscripcion->mesesAdeudados()));

        // Al pagar lo que debía, el siguiente mes cuenta desde el día en que volvió.
        $this->post(route('suscripciones.pagos.store', $suscripcion), ['meses' => 3]);
        $suscripcion->refresh();
        $this->assertSame(['2026-09-15', '2026-10-15', '2026-12-28'], $suscripcion->pagos()->sole()->meses);
        $this->assertSame('2027-01-28', $suscripcion->fecha_proximo_pago->toDateString());
        $this->assertSame(28, $suscripcion->dia_pago);
        $this->assertNull($suscripcion->huecos);
    }

    public function test_al_reactivar_a_quien_no_debia_empieza_a_contar_desde_hoy(): void
    {
        Carbon::setTestNow('2026-10-01 10:00:00');
        $suscripcion = Suscripcion::factory()->create(['dia_pago' => 15, 'fecha_proximo_pago' => '2026-10-15']);
        $this->post(route('clientes.toggle-activo', $suscripcion->cliente));

        Carbon::setTestNow('2026-12-05 10:00:00');
        $this->post(route('clientes.toggle-activo', $suscripcion->cliente));

        $suscripcion->refresh();
        $this->assertSame('2026-12-05', $suscripcion->fecha_proximo_pago->toDateString());
        $this->assertSame(5, $suscripcion->dia_pago);
        $this->assertSame(['2026-12-05'], $this->fechas($suscripcion->mesesAdeudados()));
    }

    public function test_dado_de_baja_sin_deuda_no_se_le_puede_cobrar(): void
    {
        $suscripcion = Suscripcion::factory()->create(['dia_pago' => 15, 'fecha_proximo_pago' => '2027-01-15']);
        $this->post(route('clientes.toggle-activo', $suscripcion->cliente));

        $this->get(route('cobrar.show', $suscripcion))->assertNotFound();
        $this->post(route('suscripciones.pagos.store', $suscripcion), ['meses' => 1])->assertSessionHas('error');
        $this->assertSame(0, $suscripcion->pagos()->count());
    }

    public function test_dado_de_baja_solo_se_le_cobra_lo_que_debia(): void
    {
        Carbon::setTestNow('2026-10-20 10:00:00');
        $suscripcion = $this->clienteQueDebeDesdeSeptiembre();
        $this->post(route('clientes.toggle-activo', $suscripcion->cliente));

        Carbon::setTestNow('2026-12-28 10:00:00');
        $this->get(route('cobrar.show', $suscripcion))->assertOk()->assertSee('solo se le cobra lo que debía');
        $this->post(route('suscripciones.pagos.store', $suscripcion), ['meses' => 10]);

        $this->assertSame(['2026-09-15', '2026-10-15'], $suscripcion->pagos()->sole()->meses);
    }

    public function test_la_lista_de_cobro_muestra_el_boton_con_los_meses_que_debe(): void
    {
        $suscripcion = $this->clienteQueDebeDesdeSeptiembre();
        $suscripcion->cliente->update(['nombre' => 'Luis Gómez']);

        $this->get(route('cobrar'))
            ->assertOk()
            ->assertSee('Debe 4 meses')
            ->assertSee('sep · oct · nov · dic')
            ->assertSee('Pagó los 4 meses')
            ->assertSee('$1,000')
            ->assertSee('¿Luis Gómez pagó septiembre a diciembre 2026?');
    }

    public function test_el_recibo_dice_que_meses_se_pagaron(): void
    {
        $suscripcion = $this->clienteQueDebeDesdeSeptiembre();
        $this->post(route('suscripciones.pagos.store', $suscripcion), ['meses' => 4]);

        $html = view('recibos.pdf', ['recibo' => $suscripcion->pagos()->sole()->recibo])->render();

        $this->assertStringContainsString('Meses pagados', $html);
        $this->assertStringContainsString('Septiembre a diciembre 2026', $html);
        $this->assertStringContainsString('4 meses × $250.00', $html);
    }

    public function test_descripcion_de_los_meses(): void
    {
        $this->assertSame('enero 2027', Pago::describirMeses(['2027-01-15']));
        $this->assertSame('noviembre 2026 a febrero 2027', Pago::describirMeses(['2026-11-15', '2026-12-15', '2027-01-15', '2027-02-15']));
        $this->assertSame('octubre 2026, diciembre 2026', Pago::describirMeses(['2026-10-15', '2026-12-28']));
    }
}
