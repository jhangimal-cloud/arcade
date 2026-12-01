<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Participant;
use App\Models\Score;
use App\Models\Tournament;
use App\Services\Cuadro;
use App\Services\Ranking;
use Illuminate\Http\Request;
use InvalidArgumentException;

class TournamentController extends Controller
{
    public function create(Event $event)
    {
        $juegos = $event->juegos();

        return view('panel.torneos.form', ['evento' => $event, 'juegos' => $juegos]);
    }

    public function store(Request $request, Event $event)
    {
        $datos = $request->validate([
            'name'    => ['required', 'string', 'max:160'],
            'game_id' => ['required', 'exists:games,id'],
        ], [], ['name' => 'nombre', 'game_id' => 'juego']);

        $juego = Game::findOrFail($datos['game_id']);

        $torneo = $event->tournaments()->create([
            'name'    => $datos['name'],
            'game_id' => $juego->id,
            'type'    => $juego->scoring_type,
        ]);

        return redirect()->route('panel.torneos.show', $torneo)->with('status', 'Torneo creado. Inscribe a los jugadores y luego inícialo.');
    }

    public function show(Tournament $tournament, Ranking $ranking)
    {
        $tournament->load('event', 'game', 'entries.participant');
        $inscritos = $tournament->entries->pluck('participant_id');

        $candidatos = $tournament->enInscripcion()
            ? $tournament->event->participants()->whereNotIn('id', $inscritos)->orderBy('name')->get()
            : collect();

        $rondas = $tournament->esDuelo()
            ? $tournament->matches()->with('participant1', 'participant2', 'winner')->get()->groupBy('round')
            : collect();

        $tabla = $tournament->esDuelo() ? collect() : $ranking->porJuego($tournament->event, $tournament->game, $tournament);

        return view('panel.torneos.show', ['torneo' => $tournament, 'candidatos' => $candidatos, 'rondas' => $rondas, 'tabla' => $tabla]);
    }

    public function inscribir(Request $request, Tournament $tournament)
    {
        abort_unless($tournament->enInscripcion(), 409);

        $datos = $request->validate(['participants' => ['required', 'array'], 'participants.*' => ['integer']]);

        $validos = $tournament->event->participants()->whereIn('id', $datos['participants'])->pluck('id');
        $siguiente = ((int) $tournament->entries()->max('seed')) + 1;

        foreach ($validos as $id) {
            $tournament->entries()->firstOrCreate(['participant_id' => $id], ['seed' => $siguiente++]);
        }

        return back()->with('status', $validos->count().' inscrito(s).');
    }

    public function quitar(Tournament $tournament, Participant $participant)
    {
        abort_unless($tournament->enInscripcion(), 409);
        $tournament->entries()->where('participant_id', $participant->id)->delete();

        return back()->with('status', "{$participant->name} fuera del torneo.");
    }

    public function iniciar(Tournament $tournament, Cuadro $cuadro)
    {
        try {
            $cuadro->iniciar($tournament);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['torneo' => $e->getMessage()]);
        }

        return back()->with('status', $tournament->esDuelo() ? 'Cuadro generado. Los cruces listos aparecen en la pantalla de la estación.' : 'Torneo en curso. Las marcas anotadas con el torneo cuentan para la clasificación.');
    }

    public function resultado(Request $request, GameMatch $match, Cuadro $cuadro)
    {
        $datos = $request->validate(['winner_id' => ['required', 'integer']]);
        $ganador = Participant::findOrFail($datos['winner_id']);

        try {
            $cuadro->registrarResultado($match, $ganador, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['torneo' => $e->getMessage()]);
        }

        return back()->with('status', "Ganó {$ganador->name}.");
    }

    /** Marca anotada desde la pantalla del torneo (sin pasar por una estación). */
    public function puntaje(Request $request, Tournament $tournament)
    {
        abort_unless($tournament->enCurso() && ! $tournament->esDuelo(), 409);

        $datos = $request->validate([
            'participant_id' => ['required', 'integer'],
            'value'          => ['required', 'string', 'max:20'],
        ], [], ['participant_id' => 'jugador', 'value' => 'marca']);

        abort_unless($tournament->entries()->where('participant_id', $datos['participant_id'])->exists(), 422);

        $valor = $tournament->game->interpretar($datos['value']);
        if ($valor === null || $valor <= 0) {
            return back()->withErrors(['value' => 'Marca no válida.'])->withInput();
        }

        Score::create([
            'event_id'       => $tournament->event_id,
            'game_id'        => $tournament->game_id,
            'participant_id' => $datos['participant_id'],
            'tournament_id'  => $tournament->id,
            'value'          => $valor,
            'recorded_by'    => $request->user()->id,
        ]);

        return back()->with('status', 'Marca anotada en el torneo.');
    }

    public function finalizar(Tournament $tournament, Cuadro $cuadro)
    {
        try {
            $cuadro->finalizar($tournament);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['torneo' => $e->getMessage()]);
        }

        return back()->with('status', 'Torneo finalizado. Los puestos quedaron fijados.');
    }

    public function destroy(Tournament $tournament)
    {
        $evento = $tournament->event;
        $tournament->delete();

        return redirect()->route('panel.eventos.show', $evento)->with('status', 'Torneo eliminado.');
    }
}
