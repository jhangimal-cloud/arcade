<?php

namespace App\Http\Controllers;

use App\Models\Participant;
use App\Models\Station;
use App\Support\Jugador;
use Illuminate\Http\Request;

/**
 * Lo que abre el QR pegado en la consola: registrarse en el evento. Si el
 * celular ya tiene a alguien registrado en este evento, va directo a su ficha.
 */
class QrController extends Controller
{
    public function mostrar(Request $request, Station $station)
    {
        $station->load('event', 'game');

        if (! $station->is_active || ! $station->event->estaActivo()) {
            return response()->view('publico.cerrado', ['station' => $station], 410);
        }

        $actual = Jugador::actual($request);
        if ($actual && $actual->event_id === $station->event_id) {
            return redirect()->route('yo')->with('estacion', $station->id);
        }

        return view('publico.registro', compact('station'));
    }

    public function registrar(Request $request, Station $station)
    {
        $station->load('event');
        abort_unless($station->is_active && $station->event->estaActivo(), 410);

        $datos = $request->validate([
            'name'  => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'max:30', function ($attr, $valor, $fallar) {
                $digitos = Participant::normalizarTelefono($valor);
                if (strlen($digitos) < 7 || strlen($digitos) > 15) {
                    $fallar('Escribe un número de celular válido.');
                }
            }],
        ], [], ['name' => 'nombre', 'phone' => 'celular']);

        $telefono = Participant::normalizarTelefono($datos['phone']);

        // Mismo celular en el mismo evento: es la misma persona que volvió a
        // escanear. Se le devuelve su ficha en vez de duplicarla.
        $participante = $station->event->participants()->where('phone', $telefono)->first();
        $mensaje = 'Ya estabas registrado. ¡Bienvenido de vuelta!';

        if (! $participante) {
            $participante = $station->event->participants()->create([
                'name'  => trim($datos['name']),
                'phone' => $telefono,
            ]);
            $mensaje = '¡Listo! Dale tu código al operador cada vez que juegues.';
        }

        Jugador::recordar($participante);

        return redirect()->route('yo')->with('status', $mensaje)->with('estacion', $station->id);
    }
}
