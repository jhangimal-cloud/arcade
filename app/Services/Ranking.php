<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Participant;
use App\Models\Score;
use App\Models\Tournament;
use Illuminate\Support\Collection;

/**
 * Tabla de posiciones de un juego dentro de un evento (o de un torneo). Cada
 * fila trae al participante, su mejor marca, cuántas veces jugó y su puesto.
 *
 * Puntos: el mayor manda. Tiempo: el menor. Duelos: más victorias, y a igual
 * victorias, menos derrotas. Los empates comparten puesto.
 */
class Ranking
{
    /** @return Collection<int, object{participant: Participant, valor: ?int, partidas: int, victorias: int, derrotas: int, posicion: int}> */
    public function porJuego(Event $event, Game $game, ?Tournament $torneo = null): Collection
    {
        $filas = $game->esDuelo()
            ? $this->filasDuelos($event, $game, $torneo)
            : $this->filasMarcas($event, $game, $torneo);

        return $this->numerar($filas, $game);
    }

    public function posicionDe(Participant $p, Game $game, ?Tournament $torneo = null): ?int
    {
        return $this->porJuego($p->event, $game, $torneo)->firstWhere('participant.id', $p->id)?->posicion;
    }

    private function filasMarcas(Event $event, Game $game, ?Tournament $torneo): Collection
    {
        $agregado = $game->esTiempo() ? 'MIN(value)' : 'MAX(value)';

        $query = Score::query()
            ->selectRaw("participant_id, $agregado as mejor, COUNT(*) as partidas")
            ->where('event_id', $event->id)
            ->where('game_id', $game->id)
            ->groupBy('participant_id');

        if ($torneo) {
            $query->where('tournament_id', $torneo->id);
        }

        $filas = $query->get();
        $participantes = Participant::whereIn('id', $filas->pluck('participant_id'))->get()->keyBy('id');

        return $filas
            ->map(fn ($f) => (object) [
                'participant' => $participantes[$f->participant_id],
                'valor'       => (int) $f->mejor,
                'partidas'    => (int) $f->partidas,
                'victorias'   => 0,
                'derrotas'    => 0,
            ])
            ->sortBy([
                fn ($a, $b) => $game->esTiempo() ? $a->valor <=> $b->valor : $b->valor <=> $a->valor,
                fn ($a, $b) => strcasecmp($a->participant->name, $b->participant->name),
            ])
            ->values();
    }

    private function filasDuelos(Event $event, Game $game, ?Tournament $torneo): Collection
    {
        $query = GameMatch::query()
            ->where('event_id', $event->id)
            ->where('game_id', $game->id)
            ->where('status', 'jugado')
            ->whereNotNull('participant1_id')
            ->whereNotNull('participant2_id');

        if ($torneo) {
            $query->where('tournament_id', $torneo->id);
        }

        $cuenta = [];
        foreach ($query->get() as $m) {
            foreach ([$m->participant1_id, $m->participant2_id] as $id) {
                $cuenta[$id] ??= ['v' => 0, 'd' => 0];
                $m->winner_id === $id ? $cuenta[$id]['v']++ : $cuenta[$id]['d']++;
            }
        }

        $participantes = Participant::whereIn('id', array_keys($cuenta))->get()->keyBy('id');

        return collect($cuenta)
            ->map(fn ($c, $id) => (object) [
                'participant' => $participantes[$id],
                'valor'       => $c['v'],
                'partidas'    => $c['v'] + $c['d'],
                'victorias'   => $c['v'],
                'derrotas'    => $c['d'],
            ])
            ->sortBy([
                fn ($a, $b) => $b->victorias <=> $a->victorias,
                fn ($a, $b) => $a->derrotas <=> $b->derrotas,
                fn ($a, $b) => strcasecmp($a->participant->name, $b->participant->name),
            ])
            ->values();
    }

    /** Puesto compartido en caso de empate: 1, 2, 2, 4. */
    private function numerar(Collection $filas, Game $game): Collection
    {
        $posicion = 0;
        $anterior = null;

        return $filas->values()->map(function ($fila, $i) use (&$posicion, &$anterior, $game) {
            $clave = $game->esDuelo() ? [$fila->victorias, $fila->derrotas] : [$fila->valor];
            if ($clave !== $anterior) {
                $posicion = $i + 1;
                $anterior = $clave;
            }
            $fila->posicion = $posicion;

            return $fila;
        });
    }
}
