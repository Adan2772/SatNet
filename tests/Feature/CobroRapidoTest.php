<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Suscripcion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CobroRapidoTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_invitado_no_puede_entrar_al_cobro_rapido(): void
    {
        $this->get(route('cobrar'))->assertRedirect(route('login'));
    }

    public function test_la_lista_muestra_primero_a_los_atrasados_y_oculta_a_los_dados_de_baja(): void
    {
        $alDia = Suscripcion::factory()->venceEn(10)->create();
        $alDia->cliente->update(['nombre' => 'Cliente Al Dia']);

        $atrasado = Suscripcion::factory()->venceEn(-20)->create();
        $atrasado->cliente->update(['nombre' => 'Cliente Atrasado']);

        $baja = Suscripcion::factory()->venceEn(-3)->create();
        $baja->cliente->update(['nombre' => 'Cliente De Baja', 'activo' => false]);

        $this->actingAs(User::factory()->create())
            ->get(route('cobrar'))
            ->assertOk()
            ->assertSeeInOrder(['Cliente Atrasado', 'Cliente Al Dia'])
            ->assertDontSee('Cliente De Baja');
    }

    public function test_la_busqueda_filtra_por_nombre(): void
    {
        Suscripcion::factory()->create()->cliente->update(['nombre' => 'Rosa Pérez']);
        Suscripcion::factory()->create()->cliente->update(['nombre' => 'Juan Soto']);

        $this->actingAs(User::factory()->create())
            ->get(route('cobrar', ['q' => 'Rosa']))
            ->assertSee('Rosa Pérez')
            ->assertDontSee('Juan Soto');
    }

    public function test_no_se_puede_cobrar_a_un_cliente_dado_de_baja(): void
    {
        $suscripcion = Suscripcion::factory()->create();
        $suscripcion->cliente->update(['activo' => false]);

        $this->actingAs(User::factory()->create())
            ->get(route('cobrar.show', $suscripcion))
            ->assertNotFound();
    }

    public function test_guardar_desde_el_cobro_rapido_regresa_a_la_lista_con_la_celebracion(): void
    {
        Mail::fake();
        $suscripcion = Suscripcion::factory()->venceEn(0)->create(['dia_pago' => now()->day]);

        $this->actingAs(User::factory()->create())
            ->get(route('cobrar.show', $suscripcion))
            ->assertOk()
            ->assertSee('¿Cuántos meses pagó?', escape: false);

        $this->post(route('suscripciones.pagos.store', $suscripcion), [
            'monto' => 300,
            'fecha_pago' => now()->toDateString(),
            'volver' => 'cobrar',
        ])
            ->assertRedirect(route('cobrar'))
            ->assertSessionHas('celebrar');

        $this->assertSame(1, $suscripcion->pagos()->count());
    }

    public function test_sin_volver_el_pago_regresa_a_la_ficha_del_cliente(): void
    {
        Mail::fake();
        $suscripcion = Suscripcion::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('suscripciones.pagos.store', $suscripcion), [
                'monto' => 300,
                'fecha_pago' => now()->toDateString(),
                'volver' => 'https://otro-sitio.example',
            ])
            ->assertRedirect(route('clientes.show', $suscripcion->cliente));
    }

    public function test_la_lista_de_clientes_se_muestra_por_partes(): void
    {
        Cliente::factory()->count(30)->create();

        $this->actingAs(User::factory()->create());

        $this->get(route('clientes.index'))
            ->assertOk()
            ->assertSee('Mostrando 25 de 30 clientes')
            ->assertSee('Ver más clientes');

        $this->get(route('clientes.index', ['pagina' => 2]))
            ->assertSee('Mostrando 30 de 30 clientes')
            ->assertDontSee('Ver más clientes');
    }

    public function test_el_login_recuerda_la_sesion_por_defecto(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="recordar" value="1" checked', escape: false);
    }

    public function test_las_pantallas_rediseñadas_cargan(): void
    {
        $suscripcion = Suscripcion::factory()->venceEn(-1)->create();
        $this->actingAs(User::factory()->create());

        $this->get(route('calendario'))->assertOk()->assertSee('Atrasados');
        $this->get(route('reportes.pagos'))->assertOk()->assertSee('Este mes');
        $this->get(route('planes.index'))->assertOk();
        $this->get(route('usuarios.index'))->assertOk();
        $this->get(route('clientes.create'))->assertOk()->assertSee('type="tel"', escape: false);
        $this->get(route('clientes.edit', $suscripcion->cliente))->assertOk();
        $this->get(route('suscripciones.enlace.edit', $suscripcion))->assertOk()->assertSee('Usar mi ubicación actual');
    }
}
