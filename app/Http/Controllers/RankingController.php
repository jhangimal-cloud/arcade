<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Game;
use App\Services\Ranking;
use App\Support\Jugador;
use Illuminate\Http\Request;

class RankingController extends Controller
{
    public function evento(Request $request, Event $event, Ranking $ranking)
    {
        $yo = Jugador::actual($request);
        $juegos = $event->juegos()->map(fn ($juego) => (object) [
            'juego' => $juego,
            'top'   => $ranking->porJuego($event, $juego)->take(3),
        ]);

        return view('publico.ranking-evento', compact('event', 'juegos', 'yo'));
    }

    public function juego(Request $request, Event $event, Game $game, Ranking $ranking)
    {
        $yo = Jugador::actual($request);
        $tabla = $ranking->porJuego($event, $game);

        return view('publico.ranking-juego', compact('event', 'game', 'tabla', 'yo'));
    }
}
