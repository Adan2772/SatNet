<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Suscripcion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InterfazAmigableTest extends TestCase
{
    use RefreshDatabase;

    public function test_al_registrar_un_pago_se_muestra_la_celebracion_con_whatsapp(): void
    {
        Mail::fake();

        $suscripcion = Suscripcion::factory()->venceEn(0)->create(['dia_pago' => now()->day]);
        $suscripcion->cliente->update(['nombre' => 'Rosa Pérez', 'telefono' => '55 1234 5678', 'correo' => null]);

        $response = $this->actingAs(User::factory()->create())
            ->followingRedirects()
            ->post(route('suscripciones.pagos.store', $suscripcion), [
                'monto' => 350,
                'fecha_pago' => now()->toDateString(),
            ]);

        $response->assertOk()
            ->assertSee('¡Pago registrado!', escape: false)
            ->assertSee('$'.number_format($suscripcion->plan->precio, 2))
            ->assertSee('https://wa.me/525512345678', escape: false)
            ->assertSee('Este cliente no tiene correo registrado');
    }

    public function test_whatsapp_agrega_lada_de_mexico_solo_a_numeros_de_diez_digitos(): void
    {
        $this->assertSame('https://wa.me/525512345678', (new Cliente(['telefono' => '(55) 1234-5678']))->whatsappUrl());
        $this->assertSame('https://wa.me/525512345678', (new Cliente(['telefono' => '+52 55 1234 5678']))->whatsappUrl());
        $this->assertNull((new Cliente(['telefono' => '123']))->whatsappUrl());
        $this->assertNull((new Cliente(['telefono' => null]))->whatsappUrl());
        $this->assertStringContainsString('?text=Hola%20Rosa', (new Cliente(['telefono' => '5512345678']))->whatsappUrl('Hola Rosa'));
    }

    public function test_iniciales_del_avatar(): void
    {
        $this->assertSame('MT', (new Cliente(['nombre' => 'maría  Torres López']))->iniciales());
        $this->assertSame('Á', (new Cliente(['nombre' => 'Ángel']))->iniciales());
    }

    public function test_pantallas_principales_cargan_con_la_nueva_interfaz(): void
    {
        Suscripcion::factory()->venceEn(-2)->create();
        $this->actingAs(User::factory()->create());

        $this->get(route('dashboard'))->assertOk()->assertSee('por cobrar')->assertSee('data-contar', escape: false);
        $this->get(route('clientes.index'))->assertOk()->assertSee('Cobrar')->assertSee('data-voz', escape: false);
        $this->get(route('clientes.show', Cliente::first()))->assertOk()->assertSee('Pagó')->assertSee('data-confirm-tono="exito"', escape: false);
    }
}
