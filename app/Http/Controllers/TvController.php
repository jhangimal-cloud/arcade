<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\GameMatch;
use App\Models\Tournament;
use App\Services\Cuadro;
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

    public function datos(Event $event, Ranking $ranking, Cuadro $cuadro)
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
            ->map(function (Tournament $t) use ($ranking, $cuadro) {
                if ($t->esDuelo()) {
                    $todos = $t->crucesParaCuadro()->reject(fn ($m) => $m->vacio() || $m->descanso());

                    // Primero lo que toca jugar ahora; después lo último que se jugó.
                    $porJugar = $todos->filter->listo()->sortBy([['round', 'asc'], ['position', 'asc']]);
                    $jugados = $todos->filter->jugado()->sortByDesc('updated_at');
                    $cruces = $porJugar->concat($jugados)->take(8)->values()->map(fn ($m) => [
                        'ronda'   => $m->etiqueta(),
                        'p1'      => $m->participant1?->name ?? '—',
                        'p2'      => $m->participant2?->name ?? '—',
                        'ganador' => $m->winner?->name,
                    ]);

                    $grupos = $t->formato === Tournament::GRUPOS && ! $todos->contains(fn ($m) => $m->llave !== GameMatch::GRUPO)
                        ? $cuadro->tablaDeGrupos($t)->map(fn ($filas, $g) => [
                            'grupo' => 'Grupo '.chr(64 + $g),
                            'filas' => $filas->map(fn ($f) => ['posicion' => $f->posicion, 'nombre' => $f->participant->name, 'marca' => "{$f->ganados}V · {$f->perdidos}D"])->values(),
                        ])->values()
                        : [];

                    return ['nombre' => $t->name, 'juego' => $t->game->name, 'tipo' => 'duelo', 'formato' => $t->formatoLegible(), 'cruces' => $cruces, 'grupos' => $grupos];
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

        // Podios de torneos que terminaron (o se repitieron desde el panel) hace poco.
        $podios = $event->tournaments()->where('status', Tournament::FINALIZADO)
            ->where('podio_at', '>=', now()->subMinutes(config('arcade.podio_minutos')))
            ->with('game')->orderBy('podio_at')->get()
            ->map(fn (Tournament $t) => [
                'clave'   => $t->id.'-'.$t->podio_at->timestamp,     // cambia al repetirlo: la TV lo vuelve a anunciar
                'nombre'  => $t->name,
                'juego'   => $t->game->name,
                'puestos' => $t->podio(),
            ])->values();

        return response()->json([
            'evento'        => $event->name,
            'podios'        => $podios,
            'participantes' => $event->participants()->count(),
            'partidas'      => $event->scores()->count() + $event->matches()->where('status', 'jugado')->count(),
            'juegos'        => $juegos,
            'torneos'       => $torneos,
            'hora'          => now()->format('H:i'),
        ]);
    }
}
