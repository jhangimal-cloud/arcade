<?php

namespace Tests\Feature;

use Tests\TestCase;

/** La paleta sale de la configuración y un valor vacío nunca deja la app sin color. */
class TemaTest extends TestCase
{
    public function test_las_pantallas_usan_la_paleta_configurada(): void
    {
        config(['arcade.colores.acento' => '#33d62c', 'arcade.colores.fondo' => '#050a16']);

        $this->get(route('recuperar'))->assertOk()->assertSee('--neon:#33d62c', false)->assertSee('--bg:#050a16', false);
        $this->get(route('login'))->assertOk()->assertSee('--neon:#33d62c', false);
    }

    public function test_un_color_vacio_en_el_env_cae_al_de_por_defecto(): void
    {
        putenv('ARCADE_COLOR_ACENTO=');
        $_ENV['ARCADE_COLOR_ACENTO'] = $_SERVER['ARCADE_COLOR_ACENTO'] = '';
        $config = require base_path('config/arcade.php');

        $this->assertSame('#38f0ff', $config['colores']['acento']);
    }
}
