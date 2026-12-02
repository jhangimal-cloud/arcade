<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Tournament;
use App\Services\Cuadro;
use App\Services\Ranking;
use App\Support\Jugador;
use Illuminate\Http\Request;

class TorneoPublicoController extends Controller
{
    public function ver(Request $request, Event $event, Tournament $tournament, Ranking $ranking, Cuadro $cuadro)
    {
        abort_unless($tournament->event_id === $event->id, 404);
        $tournament->load('game', 'entries.participant');
        $yo = Jugador::actual($request);

        $cruces = $tournament->esDuelo() ? $tournament->crucesParaCuadro() : collect();
        $tablas = $tournament->formato === Tournament::GRUPOS && ! $tournament->enInscripcion() ? $cuadro->tablaDeGrupos($tournament) : collect();

        $tabla = $tournament->esDuelo() ? collect() : $ranking->porJuego($event, $tournament->game, $tournament);

        return view('publico.torneo', compact('event', 'tournament', 'cruces', 'tablas', 'tabla', 'yo'));
    }
}
