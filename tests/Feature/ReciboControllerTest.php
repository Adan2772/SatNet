<?php

namespace Tests\Feature;

use App\Models\Suscripcion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReciboControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_ver_el_recibo_muestra_el_pdf_en_linea(): void
    {
        $admin = User::factory()->create();
        $suscripcion = Suscripcion::factory()->venceEn(0)->create();
        $this->actingAs($admin)->post(route('suscripciones.pagos.store', $suscripcion), ['monto' => 300, 'fecha_pago' => now()->toDateString()]);
        $recibo = $suscripcion->pagos()->first()->recibo;

        $response = $this->actingAs($admin)->get(route('recibos.show', $recibo));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
    }

    public function test_descargar_el_recibo_fuerza_la_descarga_del_pdf(): void
    {
        $admin = User::factory()->create();
        $suscripcion = Suscripcion::factory()->venceEn(0)->create();
        $this->actingAs($admin)->post(route('suscripciones.pagos.store', $suscripcion), ['monto' => 300, 'fecha_pago' => now()->toDateString()]);
        $recibo = $suscripcion->pagos()->first()->recibo;

        $response = $this->actingAs($admin)->get(route('recibos.show', $recibo).'?descargar=1');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('attachment', $response->headers->get('content-disposition'));
    }
}
