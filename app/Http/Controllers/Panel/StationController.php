<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Station;
use Illuminate\Http\Request;

class StationController extends Controller
{
    public function store(Request $request, Event $event)
    {
        $datos = $request->validate([
            'name'    => ['required', 'string', 'max:80'],
            'game_id' => ['required', 'exists:games,id'],
        ], [], ['name' => 'nombre', 'game_id' => 'juego']);

        $event->stations()->create($datos);

        return back()->with('status', 'Estación agregada. Imprime su QR desde el botón de arriba.');
    }

    public function update(Request $request, Station $station)
    {
        $datos = $request->validate([
            'name'      => ['required', 'string', 'max:80'],
            'game_id'   => ['required', 'exists:games,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $datos['is_active'] = $request->boolean('is_active');
        $station->update($datos);

        return back()->with('status', 'Estación actualizada.');
    }

    public function destroy(Station $station)
    {
        $station->delete();

        return back()->with('status', 'Estación eliminada. Las partidas anotadas en ella se conservan.');
    }

    /** Hoja para imprimir: un QR grande por estación, para pegarlo en la máquina. */
    public function qr(Event $event)
    {
        $event->load('stations.game');

        return view('panel.estaciones.qr', ['evento' => $event]);
    }
}
