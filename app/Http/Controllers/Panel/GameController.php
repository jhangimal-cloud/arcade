<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GameController extends Controller
{
    public function index()
    {
        $juegos = Game::withCount('stations')->orderBy('name')->get();

        return view('panel.juegos.index', ['juegos' => $juegos, 'juego' => new Game(['scoring_type' => Game::PUNTOS, 'unit' => 'puntos', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        Game::create($this->validar($request));

        return redirect()->route('panel.juegos.index')->with('status', 'Juego agregado al catálogo.');
    }

    public function edit(Game $game)
    {
        $juegos = Game::withCount('stations')->orderBy('name')->get();

        return view('panel.juegos.index', ['juegos' => $juegos, 'juego' => $game]);
    }

    public function update(Request $request, Game $game)
    {
        $datos = $this->validar($request);

        // El tipo de puntuación no se cambia si ya hay partidas: los valores
        // guardados dejarían de tener sentido (puntos leídos como tiempo).
        if ($datos['scoring_type'] !== $game->scoring_type && ($game->stations()->exists())) {
            return back()->withErrors(['scoring_type' => 'Este juego ya está en uso en un evento; crea otro juego si cambió la forma de puntuar.'])->withInput();
        }

        $game->update($datos);

        return redirect()->route('panel.juegos.index')->with('status', 'Juego actualizado.');
    }

    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'name'         => ['required', 'string', 'max:120'],
            'platform'     => ['nullable', 'string', 'max:80'],
            'scoring_type' => ['required', Rule::in(array_keys(Game::TIPOS))],
            'unit'         => ['nullable', 'string', 'max:30'],
            'description'  => ['nullable', 'string', 'max:1000'],
            'is_active'    => ['nullable', 'boolean'],
        ], [], ['name' => 'nombre', 'platform' => 'plataforma', 'scoring_type' => 'tipo de puntuación', 'unit' => 'unidad']);

        $datos['is_active'] = $request->boolean('is_active');
        $datos['unit'] = $datos['scoring_type'] === Game::PUNTOS ? ($datos['unit'] ?: 'puntos') : ($datos['scoring_type'] === Game::TIEMPO ? 'tiempo' : 'victorias');

        return $datos;
    }
}
