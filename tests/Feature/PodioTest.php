<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Tournament;
use App\Models\User;
use App\Services\Cuadro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Al terminar un torneo, la TV recibe el podio; el panel puede repetirlo. */
class PodioTest extends TestCase
{
    use RefreshDatabase;

    private function torneoTerminado(): Tournament
    {
        $e = Event::create(['name' => 'Evento', 'status' => 'activo']);
        $g = Game::create(['name' => 'Street Fighter', 'scoring_type' => Game::DUELO]);
        $e->stations()->create(['name' => 'PS5', 'game_id' => $g->id]);
        $t = $e->tournaments()->create(['name' => 'Copa', 'game_id' => $g->id, 'type' => Game::DUELO]);
        foreach (['Ana', 'Beto', 'Caro', 'Dani'] as $i => $n) {
            $t->entries()->create(['participant_id' => $e->participants()->create(['name' => $n, 'phone' => "6000000$i"])->id, 'seed' => $i + 1]);
        }
        $cuadro = app(Cuadro::class);
        $cuadro->iniciar($t);
        // Siempre gana el lado 1: Ana campeona, Beto subcampeón, Caro y Dani terceros.
        while ($m = GameMatch::where('tournament_id', $t->id)->where('status', 'pendiente')->whereNotNull('participant1_id')->whereNotNull('participant2_id')->first()) {
            $cuadro->registrarResultado($m, $m->participant1, null);
        }

        return $t->fresh();
    }

    public function test_la_tv_recibe_el_podio_del_torneo_recien_terminado(): void
    {
        $t = $this->torneoTerminado();

        $this->assertNotNull($t->podio_at);
        $podio = $this->getJson(route('tv.datos', $t->event))->assertOk()->json('podios.0');

        $this->assertSame('Copa', $podio['nombre']);
        $this->assertSame(['Ana'], $podio['puestos'][1]);
        $this->assertSame(['Beto'], $podio['puestos'][2]);
        $this->assertEqualsCanonicalizing(['Caro', 'Dani'], $podio['puestos'][3]);
    }

    public function test_pasado_el_rato_el_podio_sale_de_la_tv_y_repetirlo_lo_vuelve_a_lanzar(): void
    {
        $t = $this->torneoTerminado();
        $t->update(['podio_at' => now()->subHours(2)]);

        $this->getJson(route('tv.datos', $t->event))->assertJsonCount(0, 'podios');

        $this->actingAs(User::factory()->create())->post(route('panel.torneos.podio', $t))->assertSessionHasNoErrors();

        $clave = $this->getJson(route('tv.datos', $t->event))->assertJsonCount(1, 'podios')->json('podios.0.clave');
        $this->assertSame($t->id.'-'.$t->fresh()->podio_at->timestamp, $clave);
    }

    public function test_no_se_repite_el_podio_de_un_torneo_en_curso(): void
    {
        $e = Event::create(['name' => 'Evento', 'status' => 'activo']);
        $g = Game::create(['name' => 'Pac-Man', 'scoring_type' => Game::PUNTOS]);
        $t = $e->tournaments()->create(['name' => 'Reto', 'game_id' => $g->id, 'type' => Game::PUNTOS, 'status' => Tournament::EN_CURSO]);

        $this->actingAs(User::factory()->create())->post(route('panel.torneos.podio', $t))->assertStatus(409);
    }
}
