<?php

namespace Tests\Feature;

use App\Mail\RecordatorioPago;
use App\Mail\ResumenCobros;
use App\Models\Suscripcion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LogoCorreosTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_correo_del_recibo_lleva_el_logo_incrustado(): void
    {
        config(['mail.default' => 'array']);
        $enviados = [];
        Event::listen(MessageSent::class, function (MessageSent $evento) use (&$enviados) {
            $enviados[] = $evento->message;
        });

        $suscripcion = Suscripcion::factory()->create();
        $suscripcion->cliente->update(['correo' => 'cliente@ejemplo.com']);

        $this->actingAs(User::factory()->create())
            ->post(route('suscripciones.pagos.store', $suscripcion), ['meses' => 1]);

        $this->assertCount(1, $enviados);
        $correo = $enviados[0];
        $html = $correo->getHtmlBody();

        $this->assertStringContainsString('src="cid:', $html);
        $this->assertStringNotContainsString('>S</span>', $html);

        $logos = collect($correo->getAttachments())
            ->filter(fn ($parte) => $parte->getContentType() === 'image/png');
        $this->assertCount(1, $logos, 'El logo debe ir como imagen incrustada (inline).');
        $this->assertTrue(collect($correo->getAttachments())->contains(fn ($parte) => $parte->getContentType() === 'application/pdf'));
    }

    public function test_el_recordatorio_y_el_resumen_tambien_llevan_el_logo(): void
    {
        config(['mail.default' => 'array']);
        $enviados = [];
        Event::listen(MessageSent::class, function (MessageSent $evento) use (&$enviados) {
            $enviados[] = $evento->message;
        });

        $suscripcion = Suscripcion::factory()->venceEn(-1)->create();

        Mail::to('cliente@ejemplo.com')->send(new RecordatorioPago($suscripcion));
        Mail::to('admin@ejemplo.com')->send(new ResumenCobros(collect(), collect(), collect([$suscripcion])));

        $this->assertCount(2, $enviados);

        foreach ($enviados as $correo) {
            $this->assertStringContainsString('src="cid:', $correo->getHtmlBody());
            $this->assertStringNotContainsString('>S</span>', $correo->getHtmlBody());
            $this->assertTrue(collect($correo->getAttachments())->contains(fn ($parte) => $parte->getContentType() === 'image/png'));
        }
    }
}
