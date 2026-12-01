<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Game;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index()
    {
        $eventos = Event::withCount('participants', 'stations')->latest('starts_at')->latest()->get();

        return view('panel.eventos.index', compact('eventos'));
    }

    public function create()
    {
        return view('panel.eventos.form', ['evento' => new Event(['status' => 'activo'])]);
    }

    public function store(Request $request)
    {
        $evento = Event::create($this->validar($request));

        return redirect()->route('panel.eventos.show', $evento)->with('status', 'Evento creado. Ahora agrega las estaciones.');
    }

    public function show(Event $event)
    {
        $event->load('stations.game');
        $juegos = Game::where('is_active', true)->orderBy('name')->get();
        $participantes = $event->participants()->count();
        $torneos = $event->tournaments()->with('game')->withCount('entries')->get();

        return view('panel.eventos.show', ['evento' => $event, 'juegos' => $juegos, 'participantes' => $participantes, 'torneos' => $torneos]);
    }

    public function edit(Event $event)
    {
        return view('panel.eventos.form', ['evento' => $event]);
    }

    public function update(Request $request, Event $event)
    {
        $event->update($this->validar($request));

        return redirect()->route('panel.eventos.show', $event)->with('status', 'Evento actualizado.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'name'      => ['required', 'string', 'max:160'],
            'venue'     => ['nullable', 'string', 'max:160'],
            'starts_at' => ['nullable', 'date'],
            'ends_at'   => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status'    => ['required', 'in:borrador,activo,finalizado'],
        ], [], ['name' => 'nombre', 'venue' => 'lugar', 'starts_at' => 'inicio', 'ends_at' => 'fin', 'status' => 'estado']);
    }
}
