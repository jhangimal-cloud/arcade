<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Tournament;
use App\Services\Ranking;
use App\Support\Jugador;
use Illuminate\Http\Request;

class TorneoPublicoController extends Controller
{
    public function ver(Request $request, Event $event, Tournament $tournament, Ranking $ranking)
    {
        abort_unless($tournament->event_id === $event->id, 404);
        $tournament->load('game', 'entries.participant');
        $yo = Jugador::actual($request);

        $rondas = $tournament->esDuelo()
            ? $tournament->matches()->with('participant1', 'participant2', 'winner')->get()->groupBy('round')
            : collect();

        $tabla = $tournament->esDuelo() ? collect() : $ranking->porJuego($event, $tournament->game, $tournament);

        return view('publico.torneo', compact('event', 'tournament', 'rondas', 'tabla', 'yo'));
    }
}
