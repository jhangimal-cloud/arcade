<?php

namespace App\Services;

use App\Models\GameMatch;
use App\Models\Participant;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Cuadros de los torneos de duelo, en tres formatos:
 *
 *  - Eliminación simple: el cuadro de la potencia de dos siguiente, con
 *    descansos para los huecos.
 *  - Doble eliminación: cuadro de ganadores, cuadro de perdedores y gran
 *    final a un solo partido. Nadie queda fuera hasta perder dos veces.
 *  - Grupos y eliminatoria: todos contra todos dentro de cada grupo; al
 *    terminar el último cruce de grupos, los mejores pasan a un cuadro de
 *    eliminación simple que se genera solo.
 *
 * Un único motor mueve a la gente: cada cruce sabe adónde va su ganador y, en
 * doble eliminación, su perdedor. Cuando un origen se resuelve, la casilla de
 * destino se cierra (con alguien o vacía). Un cruce con sus dos casillas
 * cerradas y un solo jugador se resuelve solo; uno sin nadie también, y
 * propaga el vacío. Así los descansos funcionan igual en cualquier formato.
 *
 * Los torneos de puntos o tiempo no tienen cuadro: se clasifican por la mejor
 * marca anotada con el torneo, y "finalizar" fija los puestos.
 */
class Cuadro
{
    public function __construct(private Ranking $ranking) {}

    public function iniciar(Tournament $torneo): void
    {
        if (! $torneo->enInscripcion()) {
            throw new InvalidArgumentException('El torneo ya se inició.');
        }

        if ($torneo->entries()->count() < 2) {
            throw new InvalidArgumentException('Hacen falta al menos dos inscritos para iniciar.');
        }

        DB::transaction(function () use ($torneo) {
            $torneo->update(['status' => Tournament::EN_CURSO]);

            if (! $torneo->esDuelo()) {
                return;
            }

            $sembrados = $this->sembrados($torneo);

            match ($torneo->formato) {
                Tournament::GRUPOS => $this->generarGrupos($torneo, $sembrados),
                Tournament::DOBLE  => $this->generarLlaves($torneo, $sembrados->pluck('participant_id')->all(), doble: true),
                default            => $this->generarLlaves($torneo, $sembrados->pluck('participant_id')->all(), doble: false),
            };
        });
    }

    /** Orden de siembra: el seed que puso el operador, y al azar entre iguales. */
    private function sembrados(Tournament $torneo): Collection
    {
        return $torneo->entries()->get()
            ->shuffle()
            ->sortBy(fn (TournamentEntry $e) => $e->seed ?? PHP_INT_MAX)
            ->values();
    }

    /* ------------------------------------------------------------------ */
    /*  Eliminación simple y doble                                          */
    /* ------------------------------------------------------------------ */

    /**
     * @param  array<int,int>  $jugadores  ids en orden de siembra (el primero, cabeza de serie)
     */
    private function generarLlaves(Tournament $torneo, array $jugadores, bool $doble): void
    {
        $n = count($jugadores);
        $tamano = 2 ** (int) ceil(log(max($n, 2), 2));
        $k = (int) log($tamano, 2);

        $crear = fn (string $llave, int $ronda, int $pos) => GameMatch::create([
            'event_id' => $torneo->event_id, 'game_id' => $torneo->game_id, 'tournament_id' => $torneo->id,
            'llave' => $llave, 'round' => $ronda, 'position' => $pos,
        ]);

        // Se crea de la final hacia atrás, para enlazar cada cruce con el siguiente.
        $final = $doble ? $crear(GameMatch::GRAN_FINAL, 1, 1) : null;

        $L = [];
        if ($doble) {
            $rondasL = 2 * ($k - 1);
            for ($j = $rondasL; $j >= 1; $j--) {
                $cuantos = $tamano / (2 ** ($j % 2 === 1 ? intdiv($j + 3, 2) : intdiv($j + 2, 2)));
                for ($p = 1; $p <= $cuantos; $p++) {
                    $cruce = $crear(GameMatch::PERDEDORES, $j, $p);
                    if ($j === $rondasL) {
                        $this->enlazar($cruce, $final, 2);
                    } elseif ($j % 2 === 1) {
                        $this->enlazar($cruce, $L[$j + 1][$p], 1);                       // de ronda impar a la par: misma posición
                    } else {
                        $this->enlazar($cruce, $L[$j + 1][intdiv($p - 1, 2) + 1], ($p - 1) % 2 + 1);
                    }
                    $L[$j][$p] = $cruce;
                }
            }
        }

        $W = [];
        for ($r = $k; $r >= 1; $r--) {
            $cuantos = $tamano / (2 ** $r);
            for ($p = 1; $p <= $cuantos; $p++) {
                $cruce = $crear(GameMatch::GANADORES, $r, $p);

                if ($r < $k) {
                    $this->enlazar($cruce, $W[$r + 1][intdiv($p - 1, 2) + 1], ($p - 1) % 2 + 1);
                } elseif ($doble) {
                    $this->enlazar($cruce, $final, 1);
                }

                if ($doble) {
                    if ($k === 1) {
                        $this->enlazarPerdedor($cruce, $final, 2);                       // dos jugadores: revancha directa en la gran final
                    } elseif ($r === 1) {
                        $this->enlazarPerdedor($cruce, $L[1][intdiv($p - 1, 2) + 1], ($p - 1) % 2 + 1);
                    } else {
                        // Los que caen en ronda par entran al revés, para no repetir cruces tan pronto.
                        $destino = $r % 2 === 0 ? $cuantos + 1 - $p : $p;
                        $this->enlazarPerdedor($cruce, $L[2 * ($r - 1)][$destino], 2);
                    }
                }

                $W[$r][$p] = $cruce;
            }
        }

        // Sentar a la gente: cabezas de serie repartidas para no cruzarse pronto.
        $casillas = array_fill(0, $tamano, null);
        foreach ($this->ordenDeSiembra($tamano) as $indice => $seed) {
            $casillas[$indice] = $jugadores[$seed - 1] ?? null;
        }

        foreach ($W[1] as $p => $cruce) {
            $this->colocar($cruce, 1, $casillas[($p - 1) * 2]);
            $this->colocar($cruce, 2, $casillas[($p - 1) * 2 + 1]);
        }
    }

    private function enlazar(GameMatch $desde, GameMatch $hacia, int $casilla): void
    {
        $desde->update(['next_match_id' => $hacia->id, 'next_slot' => $casilla]);
    }

    private function enlazarPerdedor(GameMatch $desde, GameMatch $hacia, int $casilla): void
    {
        $desde->update(['loser_next_match_id' => $hacia->id, 'loser_next_slot' => $casilla]);
    }

    /**
     * Para 8: [1,8,4,5,2,7,3,6] en forma de índice => seed. Se construye
     * doblando: cada ronda intercala al rival "espejo" de cada seed.
     */
    private function ordenDeSiembra(int $tamano): array
    {
        $orden = [1];
        while (count($orden) < $tamano) {
            $total = count($orden) * 2 + 1;
            $nuevo = [];
            foreach ($orden as $seed) {
                $nuevo[] = $seed;
                $nuevo[] = $total - $seed;
            }
            $orden = $nuevo;
        }

        return $orden;
    }

    /* ------------------------------------------------------------------ */
    /*  Grupos                                                              */
    /* ------------------------------------------------------------------ */

    private function generarGrupos(Tournament $torneo, Collection $sembrados): void
    {
        $tamano = max(2, (int) $torneo->grupo_tamano);
        $grupos = max(1, (int) ceil($sembrados->count() / $tamano));

        // Reparto en serpiente: 1 2 3 · 6 5 4 · 7 8 9, para equilibrar los grupos.
        foreach ($sembrados as $i => $entrada) {
            $fila = intdiv($i, $grupos);
            $col = $i % $grupos;
            $entrada->update(['grupo' => ($fila % 2 === 0 ? $col : $grupos - 1 - $col) + 1]);
        }

        foreach ($sembrados->groupBy('grupo') as $grupo => $entradas) {
            // Todos contra todos por jornadas (método del círculo).
            $ids = $entradas->pluck('participant_id')->values()->all();
            if (count($ids) % 2 === 1) {
                $ids[] = null;
            }
            $m = count($ids);
            $pos = 0;
            for ($jornada = 1; $jornada < $m; $jornada++) {
                for ($i = 0; $i < $m / 2; $i++) {
                    [$a, $b] = [$ids[$i], $ids[$m - 1 - $i]];
                    if ($a && $b) {
                        GameMatch::create([
                            'event_id' => $torneo->event_id, 'game_id' => $torneo->game_id, 'tournament_id' => $torneo->id,
                            'llave' => GameMatch::GRUPO, 'grupo' => $grupo, 'round' => $jornada, 'position' => ++$pos,
                            'participant1_id' => $a, 'participant2_id' => $b, 'slot1_cerrado' => true, 'slot2_cerrado' => true,
                        ]);
                    }
                }
                // Rotar todos menos el primero.
                $ids = array_merge([$ids[0]], [$ids[$m - 1]], array_slice($ids, 1, $m - 2));
            }
        }
    }

    /**
     * Tabla de cada grupo: victorias primero, menos derrotas después, y la
     * siembra para desempatar. Devuelve grupo => filas ordenadas.
     *
     * @return Collection<int, Collection<int, object>>
     */
    public function tablaDeGrupos(Tournament $torneo): Collection
    {
        $entradas = $torneo->entries()->with('participant')->whereNotNull('grupo')->get();
        $cruces = GameMatch::where('tournament_id', $torneo->id)->where('llave', GameMatch::GRUPO)->where('status', 'jugado')->get();

        return $entradas->groupBy('grupo')->sortKeys()->map(function ($delGrupo) use ($cruces) {
            return $delGrupo->map(function (TournamentEntry $e) use ($cruces) {
                $suyos = $cruces->filter(fn ($m) => in_array($e->participant_id, [$m->participant1_id, $m->participant2_id], true));
                $ganados = $suyos->where('winner_id', $e->participant_id)->count();

                return (object) [
                    'participant' => $e->participant,
                    'seed'        => $e->seed ?? PHP_INT_MAX,
                    'jugados'     => $suyos->count(),
                    'ganados'     => $ganados,
                    'perdidos'    => $suyos->count() - $ganados,
                ];
            })->sortBy([
                fn ($a, $b) => $b->ganados <=> $a->ganados,
                fn ($a, $b) => $a->perdidos <=> $b->perdidos,
                fn ($a, $b) => $a->seed <=> $b->seed,
            ])->values()->map(function ($fila, $i) {
                $fila->posicion = $i + 1;

                return $fila;
            });
        });
    }

    /** Al cerrarse el último cruce de grupos, los clasificados pasan a la eliminatoria. */
    private function cerrarGruposSiTerminaron(Tournament $torneo): void
    {
        $pendientes = GameMatch::where('tournament_id', $torneo->id)->where('llave', GameMatch::GRUPO)->where('status', '!=', 'jugado')->exists();
        $yaHayCuadro = GameMatch::where('tournament_id', $torneo->id)->where('llave', '!=', GameMatch::GRUPO)->exists();

        if ($pendientes || $yaHayCuadro) {
            return;
        }

        $tablas = $this->tablaDeGrupos($torneo);
        $pasan = max(1, (int) $torneo->clasifican);

        // Primero los ganadores de grupo, luego los segundos; dentro de cada
        // tanda, el de mejor récord tiene mejor siembra.
        $orden = fn (Collection $filas) => $filas->sortBy([
            fn ($a, $b) => $b->ganados <=> $a->ganados,
            fn ($a, $b) => $a->perdidos <=> $b->perdidos,
            fn ($a, $b) => $a->seed <=> $b->seed,
        ]);
        $clasificados = collect(range(1, $pasan))
            ->flatMap(fn ($puesto) => $orden($tablas->map(fn ($filas) => $filas->get($puesto - 1))->filter()))
            ->pluck('participant.id')->values()->all();

        if (count($clasificados) < 2) {
            // Un solo grupo y pasa uno: la tabla ya decide el torneo.
            $filas = $tablas->first();
            $this->fijarPuestos($torneo, $filas->take(3)->mapWithKeys(fn ($f) => [$f->participant->id => $f->posicion])->all());

            return;
        }

        $this->generarLlaves($torneo, $clasificados, doble: false);
    }

    /* ------------------------------------------------------------------ */
    /*  Motor: colocar, resolver y cerrar                                   */
    /* ------------------------------------------------------------------ */

    public function registrarResultado(GameMatch $cruce, Participant $ganador, ?int $operadorId, ?int $estacionId = null): void
    {
        if ($cruce->jugado()) {
            throw new InvalidArgumentException('Ese cruce ya tiene resultado.');
        }

        if (! in_array($ganador->id, [$cruce->participant1_id, $cruce->participant2_id], true)) {
            throw new InvalidArgumentException('El ganador no es parte de ese cruce.');
        }

        if (! $cruce->listo()) {
            throw new InvalidArgumentException('A ese cruce todavía le falta un rival.');
        }

        $perdedor = $ganador->id === $cruce->participant1_id ? $cruce->participant2_id : $cruce->participant1_id;

        DB::transaction(fn () => $this->resolver($cruce, $ganador->id, $perdedor, $operadorId, $estacionId));
    }

    /** Sienta a alguien (o a nadie) en una casilla y la da por cerrada. */
    private function colocar(GameMatch $cruce, int $casilla, ?int $participanteId): void
    {
        $cruce->refresh();
        $cruce->update([
            "participant{$casilla}_id" => $participanteId,
            "slot{$casilla}_cerrado"   => true,
        ]);

        $this->revisar($cruce);
    }

    /** Con las dos casillas cerradas y menos de dos jugadores, el cruce se resuelve solo. */
    private function revisar(GameMatch $cruce): void
    {
        if ($cruce->jugado() || ! $cruce->slot1_cerrado || ! $cruce->slot2_cerrado) {
            return;
        }

        $p1 = $cruce->participant1_id;
        $p2 = $cruce->participant2_id;

        if ($p1 && $p2) {
            return;                                   // listo para jugarse
        }

        $this->resolver($cruce, $p1 ?: $p2, null, null, null);
    }

    private function resolver(GameMatch $cruce, ?int $ganador, ?int $perdedor, ?int $operadorId, ?int $estacionId): void
    {
        $cruce->update([
            'winner_id'   => $ganador,
            'status'      => 'jugado',
            'recorded_by' => $operadorId,
            'station_id'  => $estacionId ?? $cruce->station_id,
        ]);

        if ($cruce->next_match_id) {
            $this->colocar(GameMatch::findOrFail($cruce->next_match_id), (int) $cruce->next_slot, $ganador);
        }

        if ($cruce->loser_next_match_id) {
            $this->colocar(GameMatch::findOrFail($cruce->loser_next_match_id), (int) $cruce->loser_next_slot, $perdedor);
        }

        $torneo = $cruce->tournament()->first();

        if ($cruce->llave === GameMatch::GRUPO) {
            $this->cerrarGruposSiTerminaron($torneo);
        } elseif (! $cruce->next_match_id) {
            $this->cerrarConFinal($torneo, $cruce->fresh());
        }
    }

    /** La final decide 1.º y 2.º; el 3.º sale de la final de perdedores o de las semifinales. */
    private function cerrarConFinal(Tournament $torneo, GameMatch $final): void
    {
        $puestos = [];
        if ($final->winner_id) {
            $puestos[$final->winner_id] = 1;
        }
        if ($perdedor = $final->perdedorId()) {
            $puestos[$perdedor] = 2;
        }

        $torneo->olvidarRondas();
        $terceros = $torneo->formato === Tournament::DOBLE
            ? GameMatch::where('tournament_id', $torneo->id)->where('llave', GameMatch::PERDEDORES)->where('round', $torneo->rondasDe(GameMatch::PERDEDORES))->get()
            : GameMatch::where('tournament_id', $torneo->id)->where('llave', GameMatch::GANADORES)->where('round', $final->round - 1)->get();

        foreach ($terceros as $cruce) {
            if (($id = $cruce->perdedorId()) && ! isset($puestos[$id])) {
                $puestos[$id] = 3;
            }
        }

        $this->fijarPuestos($torneo, $puestos);
    }

    /** @param array<int,int> $puestos participante => puesto */
    private function fijarPuestos(Tournament $torneo, array $puestos): void
    {
        foreach ($puestos as $participante => $puesto) {
            TournamentEntry::where('tournament_id', $torneo->id)->where('participant_id', $participante)->update(['final_position' => $puesto]);
        }

        $torneo->update(['status' => Tournament::FINALIZADO, 'finished_at' => now(), 'podio_at' => now()]);
    }

    /** Cierra un torneo de puntos o tiempo fijando los puestos del ranking. */
    public function finalizar(Tournament $torneo): void
    {
        if ($torneo->esDuelo()) {
            throw new InvalidArgumentException('Los torneos de duelo terminan solos con la final.');
        }

        DB::transaction(function () use ($torneo) {
            $puestos = $this->ranking->porJuego($torneo->event, $torneo->game, $torneo)
                ->mapWithKeys(fn ($fila) => [$fila->participant->id => $fila->posicion])->all();

            $this->fijarPuestos($torneo, $puestos);
        });
    }
}
