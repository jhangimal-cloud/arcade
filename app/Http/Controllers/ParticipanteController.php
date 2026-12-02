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

        return view('publico.yo', ['yo' => $yo, 'evento' => $evento, 'estacion' => $estacion] + $this->datos($yo, $ranking));
    }

    /**
     * Solo la parte que cambia mientras se juega: puestos, marcas, líderes y
     * torneos. La ficha la pide cada pocos segundos y la cambia en el sitio,
     * sin recargar ni perder el código y el QR de arriba.
     */
    public function enVivo(Request $request, Ranking $ranking)
    {
        $yo = Jugador::actual($request);

        abort_unless($yo, 401);

        return response()
            ->view('publico.partials.ficha-datos', ['yo' => $yo, 'evento' => $yo->event] + $this->datos($yo, $ranking))
            ->header('Cache-Control', 'no-store');
    }

    private function datos(Participant $yo, Ranking $ranking): array
    {
        $evento = $yo->event;

        $juegos = $evento->juegos()->map(function ($juego) use ($yo, $evento, $ranking) {
            $tabla = $ranking->porJuego($evento, $juego);

            return (object) [
                'juego' => $juego,
                'fila'  => $tabla->firstWhere('participant.id', $yo->id),
                'total' => $tabla->count(),
                'lider' => $tabla->first(),
            ];
        });

        $torneos = $yo->entries()->with('tournament.game')->get()
            ->sortByDesc('tournament.created_at')->values();

        return ['juegos' => $juegos, 'torneos' => $torneos];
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
