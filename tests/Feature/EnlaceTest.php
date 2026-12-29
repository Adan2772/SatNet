<?php

namespace Tests\Feature;

use App\Models\Suscripcion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EnlaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_guarda_los_datos_tecnicos_del_enlace(): void
    {
        $admin = User::factory()->create();
        $suscripcion = Suscripcion::factory()->venceEn(0)->create();

        $this->actingAs($admin)->put(route('suscripciones.enlace.update', $suscripcion), [
            'nombre' => 'ENL-0001',
            'ip_asignada' => '10.10.1.5',
            'tipo_antena' => 'Ubiquiti LiteBeam',
            'nodo' => 'Torre Centro',
            'fecha_instalacion' => '2026-01-15',
            'estado' => 'activo',
        ])->assertRedirect(route('clientes.show', $suscripcion->cliente));

        $this->assertDatabaseHas('enlaces', [
            'suscripcion_id' => $suscripcion->id,
            'nombre' => 'ENL-0001',
            'ip_asignada' => '10.10.1.5',
        ]);
    }

    public function test_rechaza_una_ip_ya_asignada_a_otro_enlace(): void
    {
        $admin = User::factory()->create();
        $suscripcionA = Suscripcion::factory()->venceEn(0)->create();
        $suscripcionB = Suscripcion::factory()->venceEn(0)->create();

        $suscripcionA->enlace()->create([
            'nombre' => 'ENL-A',
            'ip_asignada' => '10.10.1.5',
            'fecha_instalacion' => now(),
            'estado' => 'activo',
        ]);

        $response = $this->actingAs($admin)->put(route('suscripciones.enlace.update', $suscripcionB), [
            'nombre' => 'ENL-B',
            'ip_asignada' => '10.10.1.5',
            'fecha_instalacion' => now()->format('Y-m-d'),
            'estado' => 'activo',
        ]);

        $response->assertSessionHasErrors('ip_asignada');
        $this->assertDatabaseMissing('enlaces', ['nombre' => 'ENL-B']);
    }

    public function test_permite_guardar_el_mismo_enlace_sin_disparar_su_propia_validacion_de_unicidad(): void
    {
        $admin = User::factory()->create();
        $suscripcion = Suscripcion::factory()->venceEn(0)->create();

        $suscripcion->enlace()->create([
            'nombre' => 'ENL-0001',
            'ip_asignada' => '10.10.1.5',
            'fecha_instalacion' => now(),
            'estado' => 'activo',
        ]);

        $response = $this->actingAs($admin)->put(route('suscripciones.enlace.update', $suscripcion), [
            'nombre' => 'ENL-0001',
            'ip_asignada' => '10.10.1.5',
            'fecha_instalacion' => now()->format('Y-m-d'),
            'estado' => 'suspendido',
        ]);

        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('enlaces', ['suscripcion_id' => $suscripcion->id, 'estado' => 'suspendido']);
    }

    public function test_guarda_usuario_y_contrasena_de_la_antena_con_la_contrasena_cifrada(): void
    {
        $admin = User::factory()->create();
        $suscripcion = Suscripcion::factory()->venceEn(0)->create();
        $datos = [
            'nombre' => 'ENL-0002',
            'ip_asignada' => '10.10.1.9',
            'usuario_antena' => 'ubnt',
            'contrasena_antena' => 'Clave#2026',
            'fecha_instalacion' => '2026-01-15',
            'estado' => 'activo',
        ];

        $this->actingAs($admin)->put(route('suscripciones.enlace.update', $suscripcion), $datos)
            ->assertSessionDoesntHaveErrors();

        $enlace = $suscripcion->fresh()->enlace;
        $this->assertSame('ubnt', $enlace->usuario_antena);
        $this->assertSame('Clave#2026', $enlace->contrasena_antena);

        // En la base no queda la contraseña tal cual.
        $guardada = DB::table('enlaces')->where('id', $enlace->id)->value('contrasena_antena');
        $this->assertStringNotContainsString('Clave#2026', $guardada);

        // En la ficha sale oculta, con un botón para verla.
        $this->get(route('clientes.show', $suscripcion->cliente))
            ->assertOk()
            ->assertSee('ubnt')
            ->assertSee('type="password" readonly', false)
            ->assertSee('data-ver-contrasena="ficha-contrasena-antena"', false);

        // Al editar, el formulario la trae para poder verla o cambiarla.
        $this->get(route('suscripciones.enlace.edit', $suscripcion))
            ->assertOk()
            ->assertSee('value="Clave#2026"', false);

        // Si se deja vacía, se quita.
        $this->put(route('suscripciones.enlace.update', $suscripcion), ['usuario_antena' => '', 'contrasena_antena' => ''] + $datos)
            ->assertSessionDoesntHaveErrors();

        $this->assertNull($suscripcion->fresh()->enlace->usuario_antena);
        $this->assertNull($suscripcion->fresh()->enlace->contrasena_antena);
    }
}
