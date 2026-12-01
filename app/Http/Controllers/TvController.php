<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Tournament;
use App\Services\Ranking;

/**
 * Pantalla grande del evento. La página se carga una vez y pide los datos en
 * JSON cada pocos segundos: si se cae la señal un momento, sigue mostrando lo
 * último que tenía en vez de quedarse en blanco.
 */
class TvController extends Controller
{
    public function pantalla(Event $event)
    {
        return view('publico.tv', compact('event'));
    }

    public function datos(Event $event, Ranking $ranking)
    {
        $juegos = $event->juegos()->map(fn ($juego) => [
            'nombre'    => $juego->name,
            'plataforma' => $juego->platform,
            'tipo'      => $juego->scoring_type,
            'filas'     => $ranking->porJuego($event, $juego)->take(10)->map(fn ($f) => [
                'posicion' => $f->posicion,
                'nombre'   => $f->participant->name,
                'marca'    => $juego->esDuelo() ? "{$f->victorias}V · {$f->derrotas}D" : $juego->formatear($f->valor),
                'partidas' => $f->partidas,
            ])->values(),
        ])->values();

        $torneos = $event->tournaments()->where('status', Tournament::EN_CURSO)->with('game')->get()
            ->map(function (Tournament $t) use ($ranking) {
                if ($t->esDuelo()) {
                    $total = $t->totalRondas();
                    $cruces = $t->matches()->with('participant1', 'participant2', 'winner')->get()
                        // Cruces reales: con los dos sentados, o pendientes de rival. Los descansos ya resueltos no interesan.
                        ->filter(fn ($m) => ! ($m->jugado() && (! $m->participant1_id || ! $m->participant2_id)))
                        ->filter(fn ($m) => $m->participant1_id || $m->participant2_id)
                        ->sortByDesc('round')->take(8)->sortBy([['round', 'asc'], ['position', 'asc']])->values()
                        ->map(fn ($m) => [
                            'ronda'   => Tournament::nombreRonda($m->round, $total),
                            'p1'      => $m->participant1?->name ?? '—',
                            'p2'      => $m->participant2?->name ?? '—',
                            'ganador' => $m->winner?->name,
                        ]);

                    return ['nombre' => $t->name, 'juego' => $t->game->name, 'tipo' => 'duelo', 'cruces' => $cruces];
                }

                return [
                    'nombre' => $t->name,
                    'juego'  => $t->game->name,
                    'tipo'   => 'marcas',
                    'filas'  => $ranking->porJuego($t->event, $t->game, $t)->take(8)->map(fn ($f) => [
                        'posicion' => $f->posicion,
                        'nombre'   => $f->participant->name,
                        'marca'    => $t->game->formatear($f->valor),
                    ])->values(),
                ];
            })->values();

        return response()->json([
            'evento'        => $event->name,
            'participantes' => $event->participants()->count(),
            'partidas'      => $event->scores()->count() + $event->matches()->where('status', 'jugado')->count(),
            'juegos'        => $juegos,
            'torneos'       => $torneos,
            'hora'          => now()->format('H:i'),
        ]);
    }
}
