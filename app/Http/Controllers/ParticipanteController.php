<?php

namespace App\Http\Controllers;

use App\Models\Participant;
use App\Models\Station;
use App\Services\Ranking;
use App\Support\Jugador;
use Illuminate\Http\Request;

/** La ficha del jugador en su celular: código, estadísticas y puesto por juego. */
class ParticipanteController extends Controller
{
    public function yo(Request $request, Ranking $ranking)
    {
        $yo = Jugador::actual($request);

        if (! $yo) {
            return redirect()->route('recuperar');
        }

        $evento = $yo->event;
        $estacion = session('estacion') ? Station::find(session('estacion')) : null;

        $juegos = $evento->juegos()->map(function ($juego) use ($yo, $evento, $ranking) {
            $tabla = $ranking->porJuego($evento, $juego);
            $fila = $tabla->firstWhere('participant.id', $yo->id);

            return (object) [
                'juego'      => $juego,
                'fila'       => $fila,
                'total'      => $tabla->count(),
                'lider'      => $tabla->first(),
            ];
        });

        $torneos = $yo->entries()->with('tournament.game')->get()
            ->sortByDesc('tournament.created_at')->values();

        return view('publico.yo', compact('yo', 'evento', 'juegos', 'torneos', 'estacion'));
    }

    public function recuperarForm(Request $request)
    {
        return view('publico.recuperar');
    }

    /**
     * Cambió de celular o borró la cookie: con su código y los últimos cuatro
     * dígitos del número vuelve a su ficha.
     */
    public function recuperar(Request $request)
    {
        $datos = $request->validate([
            'code'  => ['required', 'string', 'size:4'],
            'phone' => ['required', 'string', 'min:4'],
        ], [], ['code' => 'código', 'phone' => 'celular']);

        $digitos = Participant::normalizarTelefono($datos['phone']);
        $candidatos = Participant::where('code', strtoupper(trim($datos['code'])))
            ->whereHas('event', fn ($q) => $q->where('status', 'activo'))
            ->get()
            ->filter(fn ($p) => str_ends_with($p->phone, substr($digitos, -4)));

        if ($candidatos->count() !== 1) {
            return back()->withErrors(['code' => 'No encontramos ese código con ese celular en un evento activo.'])->withInput();
        }

        Jugador::recordar($candidatos->first());

        return redirect()->route('yo')->with('status', '¡De vuelta en tu ficha!');
    }

    public function salir()
    {
        Jugador::olvidar();

        return redirect()->route('recuperar')->with('status', 'Cerraste tu ficha en este celular.');
    }
}
