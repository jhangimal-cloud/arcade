<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Participant;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Torneos: cuadro de eliminación para duelos, y mejor marca para puntos y tiempo. */
class TorneoTest extends TestCase
{
    use RefreshDatabase;

    private Event $evento;
    private User $operador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->evento = Event::create(['name' => 'Evento', 'status' => 'activo']);
        $this->operador = User::factory()->create();
    }

    private function torneo(string $tipo, int $inscritos): Tournament
    {
        $juego = Game::create(['name' => 'Juego', 'scoring_type' => $tipo]);
        $this->evento->stations()->create(['name' => 'E1', 'game_id' => $juego->id]);
        $t = $this->evento->tournaments()->create(['name' => 'Torneo', 'game_id' => $juego->id, 'type' => $tipo]);

        for ($i = 1; $i <= $inscritos; $i++) {
            $p = $this->evento->participants()->create(['name' => "Jugador $i", 'phone' => '6000000'.$i]);
            $t->entries()->create(['participant_id' => $p->id, 'seed' => $i]);
        }

        return $t;
    }

    private function ganaEl(GameMatch $m, int $lado): void
    {
        $ganador = $lado === 1 ? $m->participant1_id : $m->participant2_id;
        $this->actingAs($this->operador)->post(route('panel.cruces.resultado', $m), ['winner_id' => $ganador])->assertSessionHasNoErrors();
    }

    public function test_con_cinco_inscritos_arma_cuadro_de_ocho_y_resuelve_los_descansos(): void
    {
        $t = $this->torneo(Game::DUELO, 5);

        $this->actingAs($this->operador)->post(route('panel.torneos.iniciar', $t))->assertSessionHasNoErrors();
        $t->refresh();

        $this->assertTrue($t->enCurso());
        $this->assertSame(7, $t->matches()->count());               // 4 + 2 + 1
        $this->assertSame(3, $t->totalRondas());

        $primera = $t->matches()->where('round', 1)->get();
        $this->assertSame(3, $primera->where('status', 'jugado')->count(), 'Tres descansos resueltos solos');
        $this->assertSame(1, $primera->where('status', 'pendiente')->count(), 'Un cruce real: seeds 4 y 5');

        $real = $primera->firstWhere('status', 'pendiente');
        $this->assertEqualsCanonicalizing(['Jugador 4', 'Jugador 5'], [$real->participant1->name, $real->participant2->name]);

        // El seed 1 ya espera en semifinales.
        $semis = $t->matches()->where('round', 2)->get();
        $nombres = $semis->flatMap(fn ($m) => [$m->participant1?->name, $m->participant2?->name])->filter()->all();
        $this->assertContains('Jugador 1', $nombres);
    }

    public function test_los_ganadores_avanzan_hasta_coronar_campeon(): void
    {
        $t = $this->torneo(Game::DUELO, 4);
        $this->actingAs($this->operador)->post(route('panel.torneos.iniciar', $t));

        foreach ($t->matches()->where('round', 1)->get() as $m) {
            $this->ganaEl($m, 1);
        }

        $final = $t->matches()->where('round', 2)->first();
        $this->assertTrue($final->listo());
        $this->assertSame('Jugador 1', $final->participant1->name);   // seeds 1 y 2 llegan a la final
        $this->assertSame('Jugador 2', $final->participant2->name);

        $this->ganaEl($final, 2);
        $t->refresh();

        $this->assertTrue($t->finalizado());
        $this->assertSame('Jugador 2', $t->entries()->where('final_position', 1)->first()->participant->name);
        $this->assertSame('Jugador 1', $t->entries()->where('final_position', 2)->first()->participant->name);

        $this->get(route('torneo.ver', [$this->evento, $t]))->assertOk()->assertSee('Podio');
    }

    public function test_no_se_puede_anotar_un_cruce_incompleto_ni_repetir_resultado(): void
    {
        $t = $this->torneo(Game::DUELO, 4);
        $this->actingAs($this->operador)->post(route('panel.torneos.iniciar', $t));

        $final = $t->matches()->where('round', 2)->first();
        $primero = $t->matches()->where('round', 1)->first();

        $this->actingAs($this->operador)->post(route('panel.cruces.resultado', $final), ['winner_id' => $primero->participant1_id])->assertSessionHasErrors('torneo');

        $this->ganaEl($primero, 1);
        $this->actingAs($this->operador)->post(route('panel.cruces.resultado', $primero), ['winner_id' => $primero->participant2_id])->assertSessionHasErrors('torneo');
    }

    public function test_el_cruce_se_puede_anotar_desde_la_tablet_de_la_estacion(): void
    {
        $t = $this->torneo(Game::DUELO, 2);
        $this->actingAs($this->operador)->post(route('panel.torneos.iniciar', $t));
        $estacion = $this->evento->stations()->first();
        $cruce = $t->matches()->first();

        $this->actingAs($this->operador)->get(route('panel.estacion', $estacion))->assertOk()->assertSee('Cruces de torneo pendientes');
        $this->actingAs($this->operador)->post(route('panel.estacion.duelo', $estacion), [
            'match_id' => $cruce->id, 'code1' => $cruce->participant1->code, 'code2' => $cruce->participant2->code, 'ganador' => '2',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($t->fresh()->finalizado());
        $this->assertSame($estacion->id, $cruce->fresh()->station_id);
    }

    public function test_hacen_falta_dos_inscritos_para_iniciar(): void
    {
        $t = $this->torneo(Game::DUELO, 1);

        $this->actingAs($this->operador)->post(route('panel.torneos.iniciar', $t))->assertSessionHasErrors('torneo');
        $this->assertTrue($t->fresh()->enInscripcion());
    }

    public function test_torneo_de_puntaje_clasifica_por_mejor_marca_y_finalizar_fija_puestos(): void
    {
        $t = $this->torneo(Game::PUNTOS, 3);
        $this->actingAs($this->operador)->post(route('panel.torneos.iniciar', $t));
        $estacion = $this->evento->stations()->first();
        [$j1, $j2, $j3] = $t->entries()->with('participant')->get()->pluck('participant');

        // Partida libre: no cuenta para el torneo.
        $this->actingAs($this->operador)->post(route('panel.estacion.puntaje', $estacion), ['code' => $j3->code, 'value' => '999999']);
        // Con el torneo elegido en la tablet.
        $this->actingAs($this->operador)->post(route('panel.estacion.puntaje', $estacion), ['code' => $j1->code, 'value' => '100', 'tournament_id' => $t->id]);
        $this->actingAs($this->operador)->post(route('panel.estacion.puntaje', $estacion), ['code' => $j2->code, 'value' => '300', 'tournament_id' => $t->id]);
        // Desde la pantalla del torneo.
        $this->actingAs($this->operador)->post(route('panel.torneos.puntaje', $t), ['participant_id' => $j1->id, 'value' => '500']);

        $this->actingAs($this->operador)->post(route('panel.torneos.finalizar', $t))->assertSessionHasNoErrors();

        $puestos = $t->entries()->with('participant')->get()->mapWithKeys(fn ($e) => [$e->participant->name => $e->final_position]);
        $this->assertSame(1, $puestos['Jugador 1']);
        $this->assertSame(2, $puestos['Jugador 2']);
        $this->assertNull($puestos['Jugador 3'], 'Su partida libre no cuenta en el torneo');
    }

    public function test_un_no_inscrito_no_puede_sumar_marca_al_torneo(): void
    {
        $t = $this->torneo(Game::PUNTOS, 2);
        $this->actingAs($this->operador)->post(route('panel.torneos.iniciar', $t));
        $estacion = $this->evento->stations()->first();
        $colado = $this->evento->participants()->create(['name' => 'Colado', 'phone' => '61111111']);

        $this->actingAs($this->operador)->post(route('panel.estacion.puntaje', $estacion), ['code' => $colado->code, 'value' => '100', 'tournament_id' => $t->id])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('scores', ['participant_id' => $colado->id, 'tournament_id' => null]);
    }
}
