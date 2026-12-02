<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\GameMatch;
use App\Models\Participant;
use App\Models\Score;
use App\Models\Station;
use App\Models\Tournament;
use App\Services\Cuadro;
use App\Services\Ranking;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * La pantalla del operador en la tablet de cada estación. Escribe el código
 * del jugador y la marca, y listo. Para juegos de duelo, dos códigos y quién
 * ganó. Si hay un torneo en curso de ese juego, los cruces pendientes
 * aparecen aquí mismo para anotarlos sin cambiar de pantalla.
 */
class EstacionController extends Controller
{
    public function pantalla(Station $station, Ranking $ranking)
    {
        $station->load('event', 'game');
        $juego = $station->game;

        $ultimas = $juego->esDuelo()
            ? GameMatch::with('participant1', 'participant2', 'winner')->where('station_id', $station->id)->where('status', 'jugado')->latest()->take(8)->get()
            : Score::with('participant')->where('station_id', $station->id)->latest()->take(8)->get();

        $top = $ranking->porJuego($station->event, $juego)->take(5);

        $torneos = $station->event->tournaments()
            ->where('game_id', $juego->id)
            ->where('status', Tournament::EN_CURSO)
            ->get();

        $cruces = $juego->esDuelo()
            ? GameMatch::with('participant1', 'participant2', 'tournament')
                ->whereIn('tournament_id', $torneos->pluck('id'))
                ->where('status', 'pendiente')
                ->whereNotNull('participant1_id')->whereNotNull('participant2_id')
                ->orderBy('round')->orderBy('position')->get()
            : collect();

        return view('panel.estacion', compact('station', 'juego', 'ultimas', 'top', 'torneos', 'cruces'));
    }

    /** Autocompletar por código o nombre, para la tablet. */
    public function buscar(Request $request, Station $station)
    {
        $q = trim((string) $request->query('q'));

        if ($q === '') {
            return response()->json([]);
        }

        return response()->json(
            $station->event->participants()
                ->where(fn ($w) => $w->where('code', 'like', strtoupper($q).'%')->orWhere('name', 'like', "%$q%"))
                ->orderBy('name')->take(8)->get()
                ->map(fn ($p) => ['id' => $p->id, 'code' => $p->code, 'name' => $p->name])
        );
    }

    public function puntaje(Request $request, Station $station)
    {
        $station->load('event', 'game');
        $juego = $station->game;
        abort_if($juego->esDuelo(), 404);

        $datos = $request->validate([
            'code'          => ['required', 'string'],
            'value'         => ['required', 'string', 'max:20'],
            'tournament_id' => ['nullable', 'integer'],
        ], [], ['code' => 'código', 'value' => 'marca']);

        $participante = $this->participante($station, $datos['code']);
        if (! $participante) {
            return back()->withErrors(['code' => 'No hay nadie con ese código en este evento.'])->withInput();
        }

        $valor = $juego->interpretar($datos['value']);
        if ($valor === null || $valor <= 0) {
            return back()->withErrors(['value' => $juego->esTiempo() ? 'Escribe el tiempo como 1:23.45 o en segundos (83.45).' : 'Escribe el puntaje en números.'])->withInput();
        }

        $torneo = $this->torneoValido($station, $datos['tournament_id'] ?? null, $participante);

        Score::create([
            'event_id'       => $station->event_id,
            'game_id'        => $juego->id,
            'station_id'     => $station->id,
            'participant_id' => $participante->id,
            'tournament_id'  => $torneo?->id,
            'value'          => $valor,
            'recorded_by'    => $request->user()->id,
        ]);

        return back()->with('status', "{$participante->name}: {$juego->formatear($valor)} anotado.");
    }

    public function duelo(Request $request, Station $station, Cuadro $cuadro)
    {
        $station->load('event', 'game');
        abort_unless($station->game->esDuelo(), 404);

        $datos = $request->validate([
            'code1'    => ['required', 'string'],
            'code2'    => ['required', 'string'],
            'ganador'  => ['required', 'in:1,2'],
            'match_id' => ['nullable', 'integer'],
        ], [], ['code1' => 'jugador 1', 'code2' => 'jugador 2', 'ganador' => 'ganador']);

        // Cruce de torneo: viene con su id, y los códigos ya están fijados.
        if (! empty($datos['match_id'])) {
            $cruce = GameMatch::with('tournament')->findOrFail($datos['match_id']);
            abort_unless($cruce->event_id === $station->event_id && $cruce->game_id === $station->game_id, 404);
            $ganador = $datos['ganador'] === '1' ? $cruce->participant1 : $cruce->participant2;

            try {
                $cuadro->registrarResultado($cruce, $ganador, $request->user()->id, $station->id);
            } catch (InvalidArgumentException $e) {
                return back()->withErrors(['code1' => $e->getMessage()]);
            }

            return back()->with('status', "Cruce anotado: ganó {$ganador->name}.");
        }

        $p1 = $this->participante($station, $datos['code1']);
        $p2 = $this->participante($station, $datos['code2']);

        if (! $p1 || ! $p2) {
            return back()->withErrors(['code1' => 'Revisa los códigos: alguno no existe en este evento.'])->withInput();
        }
        if ($p1->id === $p2->id) {
            return back()->withErrors(['code2' => 'Son la misma persona.'])->withInput();
        }

        $ganador = $datos['ganador'] === '1' ? $p1 : $p2;

        GameMatch::create([
            'event_id'        => $station->event_id,
            'game_id'         => $station->game_id,
            'station_id'      => $station->id,
            'participant1_id' => $p1->id,
            'participant2_id' => $p2->id,
            'winner_id'       => $ganador->id,
            'status'          => 'jugado',
            'recorded_by'     => $request->user()->id,
        ]);

        return back()->with('status', "Duelo anotado: ganó {$ganador->name}.");
    }

    private function participante(Station $station, string $codigo): ?Participant
    {
        $codigo = strtoupper(trim($codigo));

        // La tablet manda "A7K3 · Nombre" cuando se elige del autocompletar.
        $codigo = strtoupper(trim(explode('·', $codigo)[0]));

        return $station->event->participants()->where('code', $codigo)->first();
    }

    /** Un torneo sólo recibe marcas de sus inscritos y mientras esté en curso. */
    private function torneoValido(Station $station, ?int $id, Participant $p): ?Tournament
    {
        if (! $id) {
            return null;
        }

        $torneo = $station->event->tournaments()->where('game_id', $station->game_id)->where('status', Tournament::EN_CURSO)->find($id);

        if (! $torneo || ! $torneo->entries()->where('participant_id', $p->id)->exists()) {
            return null;
        }

        return $torneo;
    }
}
