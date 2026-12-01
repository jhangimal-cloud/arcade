<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Participant;
use Illuminate\Http\Request;

class ParticipantController extends Controller
{
    public function index(Request $request, Event $event)
    {
        $busqueda = trim((string) $request->query('q'));
        $participantes = $event->participants()
            ->withCount('scores')
            ->when($busqueda, fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%$busqueda%")
                ->orWhere('code', 'like', "%$busqueda%")
                ->orWhere('phone', 'like', "%$busqueda%")))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('panel.participantes.index', ['evento' => $event, 'participantes' => $participantes, 'busqueda' => $busqueda]);
    }

    /** Registro a mano, para quien no tiene celular o no le abre el QR. */
    public function store(Request $request, Event $event)
    {
        $datos = $request->validate([
            'name'  => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'max:30'],
        ], [], ['name' => 'nombre', 'phone' => 'celular']);

        $telefono = Participant::normalizarTelefono($datos['phone']);
        if ($event->participants()->where('phone', $telefono)->exists()) {
            return back()->withErrors(['phone' => 'Ese celular ya está registrado en este evento.'])->withInput();
        }

        $p = $event->participants()->create(['name' => trim($datos['name']), 'phone' => $telefono]);

        return back()->with('status', "Registrado. Su código es {$p->code}.");
    }

    public function destroy(Participant $participant)
    {
        $participant->delete();

        return back()->with('status', 'Participante eliminado junto con sus partidas.');
    }
}
