<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AvisoWhatsappTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-28 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** María Torres, plan de $350, no paga desde el 15 de noviembre: debe noviembre y diciembre. */
    private function mariaQueDebeDosMeses(): Suscripcion
    {
        $suscripcion = Suscripcion::factory()->create([
            'plan_id' => Plan::factory()->create(['precio' => 350]),
            'dia_pago' => 15,
            'fecha_proximo_pago' => '2026-11-15',
        ]);
        $suscripcion->cliente->update(['nombre' => 'María Torres', 'telefono' => '55 1234 5678']);

        return $suscripcion->fresh();
    }

    public function test_el_mensaje_dice_cuando_termino_su_periodo_y_cuanto_debe(): void
    {
        $this->assertSame(
            'Hola María, te saludamos de '.config('app.name').'. Tu periodo de internet terminó el 15 de noviembre '
            .'y tienes 2 meses pendientes (noviembre a diciembre 2026), en total $700. '
            .'Puedes pagar cuando gustes; si ya pagaste, ignora este mensaje. ¡Gracias!',
            $this->mariaQueDebeDosMeses()->mensajeRecordatorio(),
        );
    }

    public function test_el_mensaje_de_un_solo_mes(): void
    {
        $suscripcion = $this->mariaQueDebeDosMeses();
        $suscripcion->update(['fecha_proximo_pago' => '2026-12-15']);

        $this->assertStringContainsString(
            'terminó el 15 de diciembre y tienes 1 mes pendiente (diciembre 2026) de $350.',
            $suscripcion->fresh()->mensajeRecordatorio(),
        );
    }

    public function test_la_pantalla_solo_muestra_a_los_que_deben_con_el_enlace_de_whatsapp(): void
    {
        $maria = $this->mariaQueDebeDosMeses();
        $alDia = Suscripcion::factory()->create(['dia_pago' => 10, 'fecha_proximo_pago' => '2027-01-10']);
        $alDia->cliente->update(['nombre' => 'Cliente Al Dia']);

        $this->actingAs(User::factory()->create())
            ->get(route('avisos.index'))
            ->assertOk()
            ->assertSee('María Torres')
            ->assertSee('Debe 2 meses · $700')
            ->assertDontSee('Cliente Al Dia')
            ->assertSee('https://wa.me/525512345678?text=Hola%20Mar%C3%ADa', escape: false)
            ->assertSee(route('avisos.store', $maria), escape: false)
            ->assertSee('Todavía no se le ha avisado');
    }

    public function test_al_tocar_avisar_se_anota_el_aviso(): void
    {
        $maria = $this->mariaQueDebeDosMeses();
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->postJson(route('avisos.store', $maria))
            ->assertOk()
            ->assertJson(['estado' => 'Avisado hoy']);

        $aviso = $maria->avisosWhatsapp()->sole();
        $this->assertSame(2, $aviso->meses);
        $this->assertSame('700.00', $aviso->monto);
        $this->assertSame($usuario->id, $aviso->user_id);

        $this->get(route('avisos.index'))
            ->assertSee('✓ Avisado hoy')
            ->assertSee('Recordar otra vez')
            ->assertSee('Ya avisados hoy');
    }

    public function test_dice_hace_cuantos_dias_se_le_aviso(): void
    {
        $maria = $this->mariaQueDebeDosMeses();
        Carbon::setTestNow('2026-12-25 18:00:00');
        $maria->avisosWhatsapp()->create(['meses' => 2, 'monto' => 700]);
        Carbon::setTestNow('2026-12-28 09:00:00');

        $this->actingAs(User::factory()->create())
            ->get(route('cobrar'))
            ->assertSee('Avisado hace 3 días')
            ->assertSee('Recordar por WhatsApp');
    }

    public function test_sin_telefono_pide_agregarlo(): void
    {
        $maria = $this->mariaQueDebeDosMeses();
        $maria->cliente->update(['telefono' => null]);

        $this->actingAs(User::factory()->create())
            ->get(route('avisos.index'))
            ->assertSee('Sin número de WhatsApp')
            ->assertSee(route('clientes.edit', $maria->cliente), escape: false);
    }

    public function test_la_ficha_y_el_inicio_llevan_al_aviso(): void
    {
        $maria = $this->mariaQueDebeDosMeses();
        $this->actingAs(User::factory()->create());

        $this->get(route('clientes.show', $maria->cliente))->assertSee('Recordar por WhatsApp');
        $this->get(route('dashboard'))->assertSee('Avisar por WhatsApp')->assertSee('1 cliente debe');
    }

    public function test_un_invitado_no_puede_anotar_avisos(): void
    {
        $this->post(route('avisos.store', $this->mariaQueDebeDosMeses()))->assertRedirect(route('login'));
        $this->get(route('avisos.index'))->assertRedirect(route('login'));
    }
}
