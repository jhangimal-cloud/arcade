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

/**
 * Se juegan torneos completos con ganadores al azar, de 2 a 12 jugadores, en
 * los tres formatos. Lo que se comprueba es lo que haría fallar un evento de
 * verdad: que termine, que se jueguen los partidos que tocan y que nadie
 * quede fuera antes de tiempo.
 */
class FormatosDeTorneoTest extends TestCase
{
    use RefreshDatabase;

    private Event $evento;
    private Game $juego;
    private int $telefono = 60000000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->evento = Event::create(['name' => 'Evento', 'status' => 'activo']);
        $this->juego = Game::create(['name' => 'Street Fighter', 'scoring_type' => Game::DUELO]);
        $this->evento->stations()->create(['name' => 'PS5', 'game_id' => $this->juego->id]);
    }

    private function torneo(int $n, string $formato, array $extra = []): Tournament
    {
        $t = $this->evento->tournaments()->create(['name' => "T $formato $n", 'game_id' => $this->juego->id, 'type' => Game::DUELO, 'formato' => $formato] + $extra);
        for ($i = 1; $i <= $n; $i++) {
            $p = $this->evento->participants()->create(['name' => "J$i-$formato-$n", 'phone' => (string) ++$this->telefono]);
            $t->entries()->create(['participant_id' => $p->id, 'seed' => $i]);
        }

        return $t;
    }

    /** Juega cruces listos al azar hasta que el torneo termine. Devuelve los partidos jugados (sin descansos). */
    private function jugarHastaElFinal(Tournament $t): int
    {
        $cuadro = app(Cuadro::class);
        $cuadro->iniciar($t);

        for ($vueltas = 0; $vueltas < 500 && $t->fresh()->enCurso(); $vueltas++) {
            $listos = GameMatch::where('tournament_id', $t->id)->where('status', 'pendiente')
                ->whereNotNull('participant1_id')->whereNotNull('participant2_id')->get();
            $this->assertNotEmpty($listos, "El torneo {$t->name} se atascó sin cruces para jugar.");

            $m = $listos->random();
            $ganador = random_int(0, 1) ? $m->participant1 : $m->participant2;
            $cuadro->registrarResultado($m, $ganador, null);
        }

        $this->assertTrue($t->fresh()->finalizado(), "El torneo {$t->name} no terminó.");

        return GameMatch::where('tournament_id', $t->id)->where('status', 'jugado')
            ->whereNotNull('participant1_id')->whereNotNull('participant2_id')->count();
    }

    private function derrotas(Tournament $t): array
    {
        $d = [];
        foreach (GameMatch::where('tournament_id', $t->id)->where('status', 'jugado')->whereNotNull('participant1_id')->whereNotNull('participant2_id')->get() as $m) {
            $d[$m->perdedorId()] = ($d[$m->perdedorId()] ?? 0) + 1;
        }

        return $d;
    }

    public function test_eliminacion_simple_juega_n_menos_uno_y_reparte_podio(): void
    {
        foreach (range(2, 12) as $n) {
            $t = $this->torneo($n, Tournament::ELIMINACION);
            $this->assertSame($n - 1, $this->jugarHastaElFinal($t), "Eliminación con $n");

            $puestos = $t->entries()->pluck('final_position')->filter()->countBy()->all();
            $this->assertSame(1, $puestos[1] ?? 0);
            $this->assertSame(1, $puestos[2] ?? 0);
            if ($n >= 4) {
                $this->assertSame(2, $puestos[3] ?? 0, "Dos terceros (perdedores de semis) con $n");
            }
            $this->assertTrue(collect($this->derrotas($t))->every(fn ($d) => $d === 1), 'En eliminación nadie pierde dos veces');
        }
    }

    public function test_doble_eliminacion_nadie_sale_hasta_perder_dos_veces(): void
    {
        foreach (range(2, 12) as $n) {
            $t = $this->torneo($n, Tournament::DOBLE);
            $jugados = $this->jugarHastaElFinal($t);

            // Sin revancha en la gran final: 2n-3 si gana quien venía invicto, 2n-2 si gana quien venía de perdedores.
            $this->assertContains($jugados, [2 * $n - 3, 2 * $n - 2], "Doble eliminación con $n jugó $jugados");

            $campeon = $t->entries()->where('final_position', 1)->value('participant_id');
            $subcampeon = $t->entries()->where('final_position', 2)->value('participant_id');
            $derrotas = $this->derrotas($t);

            $this->assertLessThanOrEqual(1, $derrotas[$campeon] ?? 0, 'El campeón perdió como mucho una vez');
            foreach ($t->entries()->pluck('participant_id') as $id) {
                if ($id === $campeon) {
                    continue;
                }
                // Quien sale del torneo perdió dos veces; solo el subcampeón invicto hasta la final cae con una.
                $esperado = ($id === $subcampeon && ($derrotas[$id] ?? 0) === 1) ? 1 : 2;
                $this->assertSame($esperado, $derrotas[$id] ?? 0, "Doble con $n: jugador $id");
            }
            if ($n >= 3) {
                $this->assertSame(1, $t->entries()->where('final_position', 3)->count(), "Un tercero con $n");
            }
        }
    }

    public function test_grupos_todos_contra_todos_y_eliminatoria_automatica(): void
    {
        foreach ([[3, 4, 1], [5, 4, 2], [7, 4, 2], [8, 4, 2], [9, 3, 1], [12, 4, 2], [4, 4, 2], [4, 4, 1]] as [$n, $tamano, $pasan]) {
            $t = $this->torneo($n, Tournament::GRUPOS, ['grupo_tamano' => $tamano, 'clasifican' => $pasan]);
            $jugados = $this->jugarHastaElFinal($t);

            $tamanos = $t->entries()->get()->countBy('grupo');
            $grupos = $tamanos->count();
            $this->assertLessThanOrEqual(1, $tamanos->max() - $tamanos->min(), "Grupos equilibrados con $n");

            $deGrupo = $tamanos->sum(fn ($s) => $s * ($s - 1) / 2);
            $clasificados = $grupos * $pasan;
            $eliminatoria = $clasificados >= 2 ? $clasificados - 1 : 0;
            $this->assertSame($deGrupo + $eliminatoria, $jugados, "Grupos con $n, tamaño $tamano, pasan $pasan");

            // Todos jugaron contra todos los de su grupo exactamente una vez.
            $porGrupo = GameMatch::where('tournament_id', $t->id)->where('llave', 'G')->count();
            $this->assertSame($deGrupo, $porGrupo);
            $this->assertSame(1, $t->entries()->where('final_position', 1)->count());
        }
    }

    public function test_el_formulario_guarda_el_formato_solo_en_duelos(): void
    {
        $op = User::factory()->create();
        $pac = Game::create(['name' => 'Pac-Man', 'scoring_type' => Game::PUNTOS]);
        $this->evento->stations()->create(['name' => 'Arcade', 'game_id' => $pac->id]);

        $this->actingAs($op)->post(route('panel.torneos.store', $this->evento), ['name' => 'Copa', 'game_id' => $this->juego->id, 'formato' => 'grupos', 'grupo_tamano' => 3, 'clasifican' => 1]);
        $copa = Tournament::where('name', 'Copa')->first();
        $this->assertSame('grupos', $copa->formato);
        $this->assertSame(3, $copa->grupo_tamano);
        $this->assertSame(1, $copa->clasifican);

        $this->actingAs($op)->post(route('panel.torneos.store', $this->evento), ['name' => 'Reto', 'game_id' => $pac->id, 'formato' => 'doble']);
        $this->assertSame('eliminacion', Tournament::where('name', 'Reto')->value('formato'));
    }

    public function test_las_pantallas_pintan_cada_formato(): void
    {
        $op = User::factory()->create();
        foreach ([Tournament::DOBLE, Tournament::GRUPOS] as $formato) {
            $t = $this->torneo(6, $formato, $formato === Tournament::GRUPOS ? ['grupo_tamano' => 3, 'clasifican' => 2] : []);
            app(Cuadro::class)->iniciar($t);

            $panel = $this->actingAs($op)->get(route('panel.torneos.show', $t))->assertOk();
            $publico = $this->get(route('torneo.ver', [$this->evento, $t]))->assertOk();
            if ($formato === Tournament::DOBLE) {
                $panel->assertSee('Cuadro de ganadores')->assertSee('Cuadro de perdedores')->assertSee('Gran final');
                $publico->assertSee('Cuadro de perdedores');
            } else {
                $panel->assertSee('Fase de grupos')->assertSee('Grupo A')->assertSee('Grupo B')->assertSee('La eliminatoria se arma sola');
                $publico->assertSee('Grupo A');
            }
        }

        $tv = collect($this->getJson(route('tv.datos', $this->evento))->assertOk()->json('torneos'));
        $deGrupos = $tv->first(fn ($t) => str_starts_with($t['formato'] ?? '', 'Grupos'));
        $this->assertSame('Grupo A', $deGrupos['grupos'][0]['grupo'] ?? null);
        $estacion = $this->evento->stations()->first();
        $this->actingAs($op)->get(route('panel.estacion', $estacion))->assertOk()->assertSee('Grupo A · Jornada 1');
    }
}
