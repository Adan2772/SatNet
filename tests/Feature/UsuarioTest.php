<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsuarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_un_usuario_nuevo_con_pin_y_sin_correo(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('usuarios.store'), [
            'name' => 'Nuevo Admin',
            'usuario' => 'Nuevo.Admin',
            'email' => '',
            'pin' => '2580',
            'pin_confirmation' => '2580',
        ])->assertRedirect(route('usuarios.index'));

        $creado = User::where('usuario', 'nuevo.admin')->first();
        $this->assertNotNull($creado);
        $this->assertNull($creado->email);
        $this->assertTrue(Hash::check('2580', $creado->password));
    }

    public function test_rechaza_un_usuario_ya_registrado(): void
    {
        $admin = User::factory()->create();
        User::factory()->create(['usuario' => 'ocupado']);

        $this->actingAs($admin)->post(route('usuarios.store'), [
            'name' => 'Otro',
            'usuario' => 'ocupado',
            'pin' => '2580',
            'pin_confirmation' => '2580',
        ])->assertSessionHasErrors('usuario');
    }

    public function test_rechaza_usuarios_con_espacios(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('usuarios.store'), [
            'name' => 'Otro',
            'usuario' => 'maria lopez',
            'pin' => '2580',
            'pin_confirmation' => '2580',
        ])->assertSessionHasErrors('usuario');
    }

    public function test_el_pin_debe_ser_de_cuatro_numeros_y_no_facil(): void
    {
        $admin = User::factory()->create();

        foreach (['123', '12345', 'abcd', '1111', '1234', '4321', '0123'] as $pin) {
            $this->actingAs($admin)->post(route('usuarios.store'), [
                'name' => 'Otro',
                'usuario' => 'otro',
                'pin' => $pin,
                'pin_confirmation' => $pin,
            ])->assertSessionHasErrors('pin');
        }

        $this->assertDatabaseMissing('users', ['usuario' => 'otro']);
    }

    public function test_el_pin_debe_coincidir_con_la_confirmacion(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('usuarios.store'), [
            'name' => 'Otro',
            'usuario' => 'otro',
            'pin' => '2580',
            'pin_confirmation' => '2581',
        ])->assertSessionHasErrors('pin');
    }

    public function test_rechaza_un_correo_ya_registrado(): void
    {
        $admin = User::factory()->create();
        User::factory()->create(['email' => 'ocupado@satnet.test']);

        $this->actingAs($admin)->post(route('usuarios.store'), [
            'name' => 'Otro',
            'usuario' => 'otro',
            'email' => 'ocupado@satnet.test',
            'pin' => '2580',
            'pin_confirmation' => '2580',
        ])->assertSessionHasErrors('email');
    }

    public function test_edita_nombre_y_usuario_sin_tocar_el_pin(): void
    {
        $admin = User::factory()->create();
        $usuario = User::factory()->create(['name' => 'Original', 'password' => Hash::make('2580')]);

        $this->actingAs($admin)->put(route('usuarios.update', $usuario), [
            'name' => 'Actualizado',
            'usuario' => 'actualizado',
            'email' => $usuario->email,
            'pin' => '',
            'pin_confirmation' => '',
        ])->assertRedirect(route('usuarios.index'));

        $usuario->refresh();
        $this->assertSame('Actualizado', $usuario->name);
        $this->assertSame('actualizado', $usuario->usuario);
        $this->assertTrue(Hash::check('2580', $usuario->password));
    }

    public function test_edita_el_pin_cuando_se_proporciona(): void
    {
        $admin = User::factory()->create();
        $usuario = User::factory()->create();

        $this->actingAs($admin)->put(route('usuarios.update', $usuario), [
            'name' => $usuario->name,
            'usuario' => $usuario->usuario,
            'pin' => '7391',
            'pin_confirmation' => '7391',
        ]);

        $this->assertTrue(Hash::check('7391', $usuario->refresh()->password));
    }

    public function test_no_se_puede_eliminar_la_propia_cuenta(): void
    {
        $admin = User::factory()->create();
        User::factory()->create();

        $this->actingAs($admin)
            ->delete(route('usuarios.destroy', $admin))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_elimina_un_usuario_que_no_es_el_actual(): void
    {
        $admin = User::factory()->create();
        $otro = User::factory()->create();

        $this->actingAs($admin)
            ->delete(route('usuarios.destroy', $otro))
            ->assertRedirect(route('usuarios.index'));

        $this->assertDatabaseMissing('users', ['id' => $otro->id]);
    }
}
