<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FechaProximoPagoEditableTest extends TestCase
{
    use RefreshDatabase;

    public function test_al_crear_un_cliente_se_puede_fijar_la_fecha_de_proximo_pago_manualmente(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create();
        $fechaManual = now()->addDays(10)->toDateString();

        $this->actingAs($admin)->post(route('clientes.store'), [
            'nombre' => 'Cliente Manual',
            'telefono' => '',
            'correo' => '',
            'direccion' => '',
            'plan_id' => $plan->id,
            'dia_pago' => now()->day,
            'fecha_proximo_pago' => $fechaManual,
        ])->assertRedirect();

        $cliente = Cliente::where('nombre', 'Cliente Manual')->firstOrFail();
        $this->assertSame($fechaManual, $cliente->suscripcionActiva()->fecha_proximo_pago->toDateString());
    }

    public function test_al_editar_un_cliente_se_puede_corregir_la_fecha_de_proximo_pago_sin_tocar_el_dia_de_pago(): void
    {
        $admin = User::factory()->create();
        $suscripcion = Suscripcion::factory()->create(['dia_pago' => 15]);
        $cliente = $suscripcion->cliente;
        $fechaCorregida = now()->addDays(20)->toDateString();

        $this->actingAs($admin)->put(route('clientes.update', $cliente), [
            'nombre' => $cliente->nombre,
            'telefono' => '',
            'correo' => '',
            'direccion' => '',
            'plan_id' => $suscripcion->plan_id,
            'dia_pago' => 15,
            'fecha_proximo_pago' => $fechaCorregida,
        ])->assertRedirect();

        $this->assertSame($fechaCorregida, $suscripcion->refresh()->fecha_proximo_pago->toDateString());
    }

    public function test_si_se_deja_vacio_la_fecha_se_sigue_calculando_automaticamente(): void
    {
        $admin = User::factory()->create();
        $plan = Plan::factory()->create();

        $this->actingAs($admin)->post(route('clientes.store'), [
            'nombre' => 'Cliente Automatico',
            'telefono' => '',
            'correo' => '',
            'direccion' => '',
            'plan_id' => $plan->id,
            'dia_pago' => 5,
        ])->assertRedirect();

        $cliente = Cliente::where('nombre', 'Cliente Automatico')->firstOrFail();
        $this->assertNotNull($cliente->suscripcionActiva()->fecha_proximo_pago);
    }
}
