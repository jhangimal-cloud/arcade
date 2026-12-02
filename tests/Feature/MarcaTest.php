<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** La marca del negocio sale de la configuración: nombre siempre, logo solo si lo hay. */
class MarcaTest extends TestCase
{
    use RefreshDatabase;

    public function test_con_logo_se_ve_en_las_pantallas_publicas_y_en_el_ingreso(): void
    {
        config(['arcade.marca' => 'Game Hunter', 'arcade.logo' => 'marca/logo.png']);
        $evento = Event::create(['name' => 'Evento', 'status' => 'activo']);

        $this->get(route('recuperar'))->assertOk()->assertSee('Game Hunter')->assertSee('marca/logo.png');
        $this->get(route('tv', $evento))->assertOk()->assertSee('marca/logo.png');
        $this->get(route('login'))->assertOk()->assertSee('Game Hunter')->assertSee('marca/logo.png');
        $this->assertFileExists(public_path('marca/logo.png'));
    }

    public function test_sin_logo_se_muestra_solo_el_nombre(): void
    {
        config(['arcade.marca' => 'Otra Marca', 'arcade.logo' => null]);

        $this->get(route('recuperar'))->assertOk()->assertSee('Otra Marca')->assertDontSee('class="logo"', false);
    }
}
