<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Gestión de usuarios del panel y cambio de contraseña propia. */
class UsuariosTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function operador(): User
    {
        return User::factory()->create(['is_admin' => false]);
    }

    public function test_el_administrador_crea_un_operador_que_puede_entrar(): void
    {
        $this->actingAs($this->admin())->post(route('panel.usuarios.store'), [
            'name' => 'Luis', 'email' => 'LUIS@Arcade.test', 'password' => 'clave-segura', 'password_confirmation' => 'clave-segura',
        ])->assertRedirect(route('panel.usuarios.index'))->assertSessionHasNoErrors();

        $luis = User::where('email', 'luis@arcade.test')->first();
        $this->assertNotNull($luis);
        $this->assertFalse($luis->is_admin);

        auth()->logout();
        $this->post(route('login'), ['email' => 'luis@arcade.test', 'password' => 'clave-segura'])->assertRedirect(route('panel.eventos.index'));
    }

    public function test_un_operador_no_ve_ni_gestiona_usuarios(): void
    {
        $op = $this->operador();

        $this->actingAs($op)->get(route('panel.usuarios.index'))->assertForbidden();
        $this->actingAs($op)->post(route('panel.usuarios.store'), ['name' => 'X', 'email' => 'x@x.test', 'password' => '12345678', 'password_confirmation' => '12345678'])->assertForbidden();
        $this->actingAs($op)->get(route('panel.eventos.index'))->assertOk()->assertDontSee('Usuarios');
        $this->assertDatabaseMissing('users', ['email' => 'x@x.test']);
    }

    public function test_editar_sin_contrasena_la_conserva_y_con_contrasena_la_cambia(): void
    {
        $admin = $this->admin();
        $op = User::factory()->create(['password' => 'la-de-siempre']);

        $this->actingAs($admin)->put(route('panel.usuarios.update', $op), ['name' => 'Nuevo nombre', 'email' => $op->email])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('la-de-siempre', $op->fresh()->password));
        $this->assertSame('Nuevo nombre', $op->fresh()->name);

        $this->actingAs($admin)->put(route('panel.usuarios.update', $op), ['name' => 'Nuevo nombre', 'email' => $op->email, 'password' => 'otra-clave-1', 'password_confirmation' => 'otra-clave-1']);
        $this->assertTrue(Hash::check('otra-clave-1', $op->fresh()->password));
    }

    public function test_nadie_se_quita_el_rol_ni_se_borra_a_si_mismo(): void
    {
        $admin = $this->admin();
        $this->admin(); // hay otro administrador: aun así no puede consigo mismo

        $this->actingAs($admin)->put(route('panel.usuarios.update', $admin), ['name' => $admin->name, 'email' => $admin->email])->assertSessionHasErrors('is_admin');
        $this->assertTrue($admin->fresh()->is_admin);

        $this->actingAs($admin)->delete(route('panel.usuarios.destroy', $admin))->assertSessionHasErrors('usuario');
        $this->assertModelExists($admin);
    }

    public function test_siempre_queda_un_administrador(): void
    {
        $unico = $this->admin();
        $otro = $this->admin();

        // Quitar a otro administrador mientras queden dos: vale.
        $this->actingAs($unico)->delete(route('panel.usuarios.destroy', $otro))->assertSessionHasNoErrors();
        $this->assertModelMissing($otro);
        $this->assertSame(1, User::where('is_admin', true)->count());
    }

    public function test_correo_repetido_no_se_acepta(): void
    {
        $admin = $this->admin();
        $op = $this->operador();

        $this->actingAs($admin)->post(route('panel.usuarios.store'), ['name' => 'Copia', 'email' => $op->email, 'password' => '12345678', 'password_confirmation' => '12345678'])->assertSessionHasErrors('email');
    }

    public function test_cambiar_mi_contrasena_exige_la_actual(): void
    {
        $yo = User::factory()->create(['password' => 'actual-123']);

        $this->actingAs($yo)->put(route('panel.cuenta.update'), ['current_password' => 'equivocada', 'password' => 'nueva-1234', 'password_confirmation' => 'nueva-1234'])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('actual-123', $yo->fresh()->password));

        $this->actingAs($yo)->put(route('panel.cuenta.update'), ['current_password' => 'actual-123', 'password' => 'nueva-1234', 'password_confirmation' => 'otra-cosa'])->assertSessionHasErrors('password');

        $this->actingAs($yo)->put(route('panel.cuenta.update'), ['current_password' => 'actual-123', 'password' => 'nueva-1234', 'password_confirmation' => 'nueva-1234'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('nueva-1234', $yo->fresh()->password));
    }

    public function test_cualquier_usuario_ve_mi_cuenta(): void
    {
        $this->actingAs($this->operador())->get(route('panel.cuenta.edit'))->assertOk()->assertSee('Cambiar contraseña');
    }
}
