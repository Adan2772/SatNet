<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Cliente;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\User;
use App\Support\TarjetaBienvenida;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TarjetaBienvenidaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-29 10:00:00');
        config(['satnet.tolerancia_dias' => 5]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function clienteNuevo(): Suscripcion
    {
        $suscripcion = Suscripcion::factory()->create([
            'plan_id' => Plan::factory()->create(['nombre' => 'Plan Hogar', 'velocidad_mbps' => 20, 'precio' => 350]),
            'dia_pago' => 29,
            'fecha_proximo_pago' => '2027-01-29',
        ]);
        $suscripcion->cliente->update(['nombre' => 'María Torres', 'telefono' => '55 1234 5678']);

        return $suscripcion->fresh(['cliente', 'plan', 'enlace']);
    }

    public function test_la_tarjeta_lleva_paquete_fechas_tolerancia_y_contacto(): void
    {
        $textos = implode("\n", (new TarjetaBienvenida($this->clienteNuevo()))->textos());

        foreach ([
            'María Torres',
            'Plan Hogar',
            '20 Mbps  ·  $350.00 al mes',
            'Instalado el 29 de diciembre de 2026',
            'Día 29 de cada mes',
            'Tu primer pago: 29 de enero de 2027',
            'Tienes 5 días después de tu fecha de pago para pagar.',
            'Fecha límite de tu primer pago: 3 de febrero de 2027',
            'Si no pagas dentro de esos días, tu servicio se suspende.',
            'Efectivo o transferencia',
            'Puedes pagar tu servicio en Papelería Conchita.',
            '496 143 6233',
            'Es importante que guardes tus recibos para futuras aclaraciones.',
        ] as $esperado) {
            $this->assertStringContainsString($esperado, $textos);
        }
    }

    public function test_los_datos_del_negocio_se_cambian_y_un_dato_vacio_no_sale(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('negocio.update'), [
                'nombre_negocio' => 'SATNET',
                'telefono_contacto' => '4961112233',
                'formas_pago' => 'Solo efectivo',
                'datos_transferencia' => '',
                'lugar_pago' => '',
                'aviso_suspension' => 'Se corta el servicio.',
                'nota' => '',
            ])
            ->assertRedirect(route('negocio.edit'));

        $this->assertSame('', Ajuste::negocio()['lugar_pago']);

        $textos = implode("\n", (new TarjetaBienvenida($this->clienteNuevo()))->textos());
        $this->assertStringContainsString('496 111 2233', $textos);
        $this->assertStringContainsString('Solo efectivo', $textos);
        $this->assertStringContainsString('Se corta el servicio.', $textos);
        $this->assertStringNotContainsString('Papelería', $textos);
    }

    public function test_la_imagen_es_un_png_vertical(): void
    {
        $suscripcion = $this->clienteNuevo();

        $respuesta = $this->actingAs(User::factory()->create())
            ->get(route('clientes.bienvenida', $suscripcion->cliente))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        [$ancho, $alto] = getimagesizefromstring($respuesta->getContent());
        $this->assertSame(1080, $ancho);
        $this->assertGreaterThan($ancho, $alto);

        $this->get(route('clientes.bienvenida', $suscripcion->cliente).'?descargar=1')
            ->assertHeader('Content-Disposition', 'attachment; filename="bienvenida-maria-torres.png"');
    }

    public function test_sin_plan_activo_no_hay_tarjeta_y_sin_sesion_no_se_ve(): void
    {
        $cliente = Cliente::factory()->create();

        $this->get(route('clientes.bienvenida', $cliente))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('clientes.bienvenida', $cliente))
            ->assertNotFound();
    }

    public function test_al_crear_un_cliente_se_ofrece_mandar_la_bienvenida(): void
    {
        $plan = Plan::factory()->create(['activo' => true]);

        $respuesta = $this->actingAs(User::factory()->create())
            ->followingRedirects()
            ->post(route('clientes.store'), [
                'nombre' => 'Juan Pérez',
                'telefono' => '4961234567',
                'correo' => '',
                'direccion' => '',
                'plan_id' => $plan->id,
                'dia_pago' => 10,
            ]);

        $respuesta->assertOk()
            ->assertSee('¡Cliente registrado!')
            ->assertSee('Mandar bienvenida por WhatsApp');

        // En la ficha, después, el botón sigue disponible pero sin el aviso.
        $this->get(route('clientes.show', Cliente::firstWhere('nombre', 'Juan Pérez')))
            ->assertSee('Mandar bienvenida por WhatsApp')
            ->assertDontSee('¡Cliente registrado!');
    }
}
