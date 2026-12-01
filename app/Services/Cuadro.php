<?php

namespace App\Services;

use App\Models\GameMatch;
use App\Models\Participant;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Cuadro de eliminación simple para torneos de duelo.
 *
 * Con N inscritos se arma el cuadro de la potencia de dos siguiente; los
 * huecos son descansos (byes) que se resuelven solos al generar. El ganador
 * de cada cruce avanza a la casilla que le toca del cruce siguiente.
 *
 * Para torneos de puntos o tiempo no hay cuadro: la clasificación sale del
 * ranking de las partidas anotadas con el torneo, y finalizar fija puestos.
 */
class Cuadro
{
    public function __construct(private Ranking $ranking) {}

    public function iniciar(Tournament $torneo): void
    {
        if (! $torneo->enInscripcion()) {
            throw new InvalidArgumentException('El torneo ya se inició.');
        }

        $inscritos = $torneo->entries()->count();

        if ($inscritos < 2) {
            throw new InvalidArgumentException('Hacen falta al menos dos inscritos para iniciar.');
        }

        DB::transaction(function () use ($torneo) {
            if ($torneo->esDuelo()) {
                $this->generar($torneo);
            }

            $torneo->update(['status' => Tournament::EN_CURSO]);
        });
    }

    private function generar(Tournament $torneo): void
    {
        // Orden de siembra: el seed que puso el operador, y al azar entre iguales.
        $entradas = $torneo->entries()->get()
            ->shuffle()
            ->sortBy(fn (TournamentEntry $e) => $e->seed ?? PHP_INT_MAX)
            ->values();

        $n = $entradas->count();
        $tamano = 2 ** (int) ceil(log($n, 2));
        $rondas = (int) log($tamano, 2);

        // Posiciones estándar de siembra para que los cabezas de serie no se
        // crucen pronto: 1 contra el último hueco, 2 contra el penúltimo…
        $orden = $this->ordenDeSiembra($tamano);
        $casillas = array_fill(0, $tamano, null);
        foreach ($orden as $indice => $seed) {
            $casillas[$indice] = $entradas->get($seed - 1)?->participant_id;
        }

        // Crear todos los cruces de todas las rondas, de la final hacia atrás,
        // para poder enlazar cada uno con el siguiente.
        $porRonda = [];
        for ($r = $rondas; $r >= 1; $r--) {
            $cantidad = $tamano / (2 ** $r);
            for ($pos = 1; $pos <= $cantidad; $pos++) {
                $siguiente = $porRonda[$r + 1][intdiv($pos - 1, 2) + 1] ?? null;
                $porRonda[$r][$pos] = GameMatch::create([
                    'event_id'      => $torneo->event_id,
                    'game_id'       => $torneo->game_id,
                    'tournament_id' => $torneo->id,
                    'round'         => $r,
                    'position'      => $pos,
                    'next_match_id' => $siguiente?->id,
                    'next_slot'     => $siguiente ? (($pos - 1) % 2) + 1 : null,
                ]);
            }
        }

        // Sentar a la gente en la primera ronda y resolver los descansos.
        foreach ($porRonda[1] as $pos => $cruce) {
            $p1 = $casillas[($pos - 1) * 2];
            $p2 = $casillas[($pos - 1) * 2 + 1];
            $cruce->update(['participant1_id' => $p1, 'participant2_id' => $p2]);

            if ($p1 && ! $p2) {
                $this->avanzar($cruce->fresh(), $p1, null);
            } elseif ($p2 && ! $p1) {
                $this->avanzar($cruce->fresh(), $p2, null);
            }
        }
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

        DB::transaction(fn () => $this->avanzar($cruce, $ganador->id, $operadorId, $estacionId));
    }

    private function avanzar(GameMatch $cruce, int $ganadorId, ?int $operadorId, ?int $estacionId = null): void
    {
        $cruce->update([
            'winner_id'   => $ganadorId,
            'status'      => 'jugado',
            'recorded_by' => $operadorId,
            'station_id'  => $estacionId ?? $cruce->station_id,
        ]);

        if ($cruce->next_match_id) {
            GameMatch::whereKey($cruce->next_match_id)->update([
                $cruce->next_slot === 1 ? 'participant1_id' : 'participant2_id' => $ganadorId,
            ]);

            return;
        }

        // Era la final: campeón y subcampeón, y el torneo se cierra.
        $torneo = $cruce->tournament;
        TournamentEntry::where('tournament_id', $torneo->id)->where('participant_id', $ganadorId)->update(['final_position' => 1]);
        if ($perdedor = $cruce->fresh()->perdedorId()) {
            TournamentEntry::where('tournament_id', $torneo->id)->where('participant_id', $perdedor)->update(['final_position' => 2]);
        }
        $torneo->update(['status' => Tournament::FINALIZADO]);
    }

    /** Cierra un torneo de puntos o tiempo fijando los puestos del ranking. */
    public function finalizar(Tournament $torneo): void
    {
        if ($torneo->esDuelo()) {
            throw new InvalidArgumentException('Los torneos de duelo terminan solos con la final.');
        }

        DB::transaction(function () use ($torneo) {
            foreach ($this->ranking->porJuego($torneo->event, $torneo->game, $torneo) as $fila) {
                TournamentEntry::where('tournament_id', $torneo->id)
                    ->where('participant_id', $fila->participant->id)
                    ->update(['final_position' => $fila->posicion]);
            }
            $torneo->update(['status' => Tournament::FINALIZADO]);
        });
    }
}
