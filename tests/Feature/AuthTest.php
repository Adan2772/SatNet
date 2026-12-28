<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_invitado_no_puede_ver_el_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_inicia_sesion_con_usuario_y_pin(): void
    {
        $admin = User::factory()->create(['usuario' => 'maria', 'password' => '2580']);

        $response = $this->post(route('login.store'), [
            'usuario' => 'maria',
            'pin' => '2580',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_el_usuario_no_distingue_mayusculas_ni_espacios(): void
    {
        $admin = User::factory()->create(['usuario' => 'maria', 'password' => '2580']);

        $this->post(route('login.store'), ['usuario' => '  Maria ', 'pin' => '2580']);

        $this->assertAuthenticatedAs($admin);
    }

    public function test_rechaza_un_pin_incorrecto(): void
    {
        User::factory()->create(['usuario' => 'maria', 'password' => '2580']);

        $response = $this->post(route('login.store'), [
            'usuario' => 'maria',
            'pin' => '9999',
        ]);

        $response->assertSessionHasErrors('usuario');
        $this->assertGuest();
    }

    public function test_ya_no_se_entra_con_el_correo(): void
    {
        $admin = User::factory()->create(['usuario' => 'maria', 'password' => '2580']);

        $this->post(route('login.store'), ['usuario' => $admin->email, 'pin' => '2580']);

        $this->assertGuest();
    }

    public function test_una_cuenta_anterior_entra_con_su_contrasena_de_letras(): void
    {
        $admin = User::factory()->create(['usuario' => 'admin', 'password' => 'secreto123']);

        $this->post(route('login.store'), ['usuario' => 'admin', 'pin' => 'secreto123']);

        $this->assertAuthenticatedAs($admin);
    }

    public function test_bloquea_al_usuario_tras_cinco_intentos_fallidos(): void
    {
        RateLimiter::clear('login:maria');
        User::factory()->create(['usuario' => 'maria', 'password' => '2580']);

        // El límite por usuario se prueba sin el límite general por IP de la ruta.
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        foreach (range(1, 5) as $intento) {
            $this->post(route('login.store'), ['usuario' => 'maria', 'pin' => '000'.$intento]);
        }

        $response = $this->post(route('login.store'), ['usuario' => 'maria', 'pin' => '2580']);

        $response->assertSessionHasErrors('usuario');
        $this->assertStringContainsString('Demasiados intentos', session('errors')->first('usuario'));
        $this->assertGuest();
    }
}
