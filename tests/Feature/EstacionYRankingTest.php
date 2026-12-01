<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Game;
use App\Models\Participant;
use App\Models\Station;
use App\Models\User;
use App\Services\Ranking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** El operador anota desde la tablet y el ranking se ordena según el tipo de juego. */
class EstacionYRankingTest extends TestCase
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

    private function estacion(string $tipo): Station
    {
        $juego = Game::create(['name' => 'Juego '.$tipo, 'scoring_type' => $tipo]);

        return $this->evento->stations()->create(['name' => 'Estación', 'game_id' => $juego->id]);
    }

    private function jugador(string $nombre): Participant
    {
        return $this->evento->participants()->create(['name' => $nombre, 'phone' => (string) random_int(60000000, 69999999)]);
    }

    public function test_la_pantalla_de_la_estacion_exige_sesion(): void
    {
        $e = $this->estacion(Game::PUNTOS);

        $this->get(route('panel.estacion', $e))->assertRedirect(route('login'));
        $this->post(route('panel.estacion.puntaje', $e), ['code' => 'XXXX', 'value' => '10'])->assertRedirect(route('login'));
    }

    public function test_puntaje_mayor_gana_y_cuenta_la_mejor_marca(): void
    {
        $e = $this->estacion(Game::PUNTOS);
        $ana = $this->jugador('Ana');
        $beto = $this->jugador('Beto');

        $this->actingAs($this->operador)->post(route('panel.estacion.puntaje', $e), ['code' => $ana->code, 'value' => '12.500'])->assertSessionHasNoErrors();
        $this->actingAs($this->operador)->post(route('panel.estacion.puntaje', $e), ['code' => strtolower($beto->code), 'value' => '20000']);
        $this->actingAs($this->operador)->post(route('panel.estacion.puntaje', $e), ['code' => $ana->code, 'value' => '30000']);

        $tabla = app(Ranking::class)->porJuego($this->evento, $e->game);

        $this->assertSame(['Ana', 'Beto'], $tabla->pluck('participant.name')->all());
        $this->assertSame(30000, $tabla[0]->valor);
        $this->assertSame(2, $tabla[0]->partidas);
        $this->assertSame([1, 2], $tabla->pluck('posicion')->all());
    }

    public function test_menor_tiempo_gana_y_se_interpreta_en_varios_formatos(): void
    {
        $e = $this->estacion(Game::TIEMPO);
        $ana = $this->jugador('Ana');
        $beto = $this->jugador('Beto');

        $this->actingAs($this->operador)->post(route('panel.estacion.puntaje', $e), ['code' => $ana->code, 'value' => '1:23.45']);
        $this->actingAs($this->operador)->post(route('panel.estacion.puntaje', $e), ['code' => $beto->code, 'value' => '79,9']);

        $tabla = app(Ranking::class)->porJuego($this->evento, $e->game);

        $this->assertSame('Beto', $tabla[0]->participant->name);
        $this->assertSame(79900, $tabla[0]->valor);
        $this->assertSame(83450, $tabla[1]->valor);
        $this->assertSame('1:23.45', $e->game->formatear(83450));

        $this->actingAs($this->operador)->post(route('panel.estacion.puntaje', $e), ['code' => $ana->code, 'value' => 'rápido'])->assertSessionHasErrors('value');
    }

    public function test_los_empates_comparten_puesto(): void
    {
        $e = $this->estacion(Game::PUNTOS);
        foreach ([['Ana', 100], ['Beto', 100], ['Caro', 50]] as [$n, $v]) {
            $this->actingAs($this->operador)->post(route('panel.estacion.puntaje', $e), ['code' => $this->jugador($n)->code, 'value' => (string) $v]);
        }

        $this->assertSame([1, 1, 3], app(Ranking::class)->porJuego($this->evento, $e->game)->pluck('posicion')->all());
    }

    public function test_un_codigo_desconocido_no_anota_nada(): void
    {
        $e = $this->estacion(Game::PUNTOS);

        $this->actingAs($this->operador)->post(route('panel.estacion.puntaje', $e), ['code' => 'ZZZZ', 'value' => '10'])->assertSessionHasErrors('code');
        $this->assertDatabaseCount('scores', 0);
    }

    public function test_duelo_libre_ordena_por_victorias(): void
    {
        $e = $this->estacion(Game::DUELO);
        $ana = $this->jugador('Ana');
        $beto = $this->jugador('Beto');
        $caro = $this->jugador('Caro');

        $this->actingAs($this->operador)->post(route('panel.estacion.duelo', $e), ['code1' => $ana->code, 'code2' => $beto->code, 'ganador' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($this->operador)->post(route('panel.estacion.duelo', $e), ['code1' => $caro->code, 'code2' => $ana->code, 'ganador' => '2']);
        $this->actingAs($this->operador)->post(route('panel.estacion.duelo', $e), ['code1' => $beto->code, 'code2' => $caro->code, 'ganador' => '1']);
        $this->actingAs($this->operador)->post(route('panel.estacion.duelo', $e), ['code1' => $ana->code, 'code2' => $ana->code, 'ganador' => '1'])->assertSessionHasErrors('code2');

        $tabla = app(Ranking::class)->porJuego($this->evento, $e->game);

        $this->assertSame(['Ana', 'Beto', 'Caro'], $tabla->pluck('participant.name')->all());
        $this->assertSame([2, 1, 0], $tabla->pluck('victorias')->all());
    }

    public function test_la_ficha_y_la_tv_muestran_el_puesto(): void
    {
        $e = $this->estacion(Game::PUNTOS);
        $ana = $this->jugador('Ana');
        $beto = $this->jugador('Beto');
        $this->actingAs($this->operador)->post(route('panel.estacion.puntaje', $e), ['code' => $ana->code, 'value' => '100']);
        $this->actingAs($this->operador)->post(route('panel.estacion.puntaje', $e), ['code' => $beto->code, 'value' => '200']);

        $this->withCookie(Participant::COOKIE, $ana->token)->get(route('yo'))->assertOk()->assertSee('#2')->assertSee('Líder');
        $this->get(route('ranking.juego', [$this->evento, $e->game]))->assertOk()->assertSeeInOrder(['Beto', 'Ana']);
        $this->get(route('tv', $this->evento))->assertOk();
        $this->getJson(route('tv.datos', $this->evento))->assertOk()
            ->assertJsonPath('participantes', 2)
            ->assertJsonPath('juegos.0.filas.0.nombre', 'Beto');
    }

    public function test_el_buscador_de_la_tablet_encuentra_por_codigo_o_nombre(): void
    {
        $e = $this->estacion(Game::PUNTOS);
        $ana = $this->jugador('Ana María');

        $this->actingAs($this->operador)->getJson(route('panel.estacion.buscar', [$e, 'q' => substr($ana->code, 0, 2)]))->assertJsonFragment(['code' => $ana->code]);
        $this->actingAs($this->operador)->getJson(route('panel.estacion.buscar', [$e, 'q' => 'mar']))->assertJsonFragment(['name' => 'Ana María']);
    }
}
