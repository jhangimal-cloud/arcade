<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Game;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Exportar resultados: la hoja para Excel y la página de imágenes para redes. */
class ResultadosTest extends TestCase
{
    use RefreshDatabase;

    private function eventoConPartidas(): Event
    {
        $e = Event::create(['name' => 'Fiesta ACME', 'status' => 'activo', 'venue' => 'Salón Las Palmas']);
        $pac = Game::create(['name' => 'Pac-Man', 'scoring_type' => Game::PUNTOS, 'platform' => 'Arcade']);
        $estacion = $e->stations()->create(['name' => 'Arcade 1', 'game_id' => $pac->id]);
        $op = User::factory()->create();
        foreach ([['Ana Pérez', '61111111', '500'], ['Beto Ruiz', '62222222', '300']] as [$n, $tel, $v]) {
            $p = $e->participants()->create(['name' => $n, 'phone' => $tel]);
            $this->actingAs($op)->post(route('panel.estacion.puntaje', $estacion), ['code' => $p->code, 'value' => $v]);
        }

        return $e;
    }

    public function test_la_hoja_de_resultados_abre_en_excel_con_tildes(): void
    {
        $e = $this->eventoConPartidas();

        $r = $this->actingAs(User::factory()->create())->get(route('panel.eventos.resultados', $e))->assertOk();
        $csv = $r->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv, 'Con BOM para que Excel lea UTF-8');
        $this->assertStringContainsString('attachment; filename=resultados-fiesta-acme.csv', $r->headers->get('content-disposition'));
        $this->assertStringContainsString('Juego;Plataforma;Puesto;Jugador', $csv);
        $this->assertStringContainsString('Pac-Man;Arcade;1;"Ana Pérez"', $csv);
        $this->assertStringContainsString('Beto Ruiz', $csv);
    }

    public function test_la_pagina_de_imagenes_lleva_los_datos_y_la_marca(): void
    {
        config(['arcade.marca' => 'Game Hunter']);
        $e = $this->eventoConPartidas();

        $this->actingAs(User::factory()->create())->get(route('panel.eventos.compartir', $e))
            ->assertOk()
            ->assertSee('id="datos-imagenes"', false)
            ->assertSee('"marca":"Game Hunter"', false)
            ->assertSee('"nombre":'.json_encode('Ana Pérez'), false)
            ->assertSee('"nombre":"Beto Ruiz"', false);
    }

    public function test_sin_sesion_no_se_exporta_nada(): void
    {
        $e = $this->eventoConPartidas();
        auth()->logout();

        $this->get(route('panel.eventos.resultados', $e))->assertRedirect(route('login'));
        $this->get(route('panel.eventos.compartir', $e))->assertRedirect(route('login'));
    }
}
