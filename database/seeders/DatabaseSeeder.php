<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Datos de arranque para DEV: un operador y un catálogo de juegos de ejemplo. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'operador@arcade.test'], ['name' => 'Operador', 'password' => 'password', 'is_admin' => true]);

        $juegos = [
            ['Pac-Man', 'Arcade', Game::PUNTOS, 'puntos'],
            ['Galaga', 'Arcade', Game::PUNTOS, 'puntos'],
            ['Donkey Kong', 'Arcade', Game::PUNTOS, 'puntos'],
            ['Mario Kart 8 — Contrarreloj', 'Nintendo Switch', Game::TIEMPO, 'tiempo'],
            ['Street Fighter 6', 'PlayStation 5', Game::DUELO, 'victorias'],
            ['Mortal Kombat 1', 'PlayStation 5', Game::DUELO, 'victorias'],
            ['FIFA / EA FC 25', 'PlayStation 5', Game::DUELO, 'victorias'],
            ['Tetris', 'Arcade', Game::PUNTOS, 'puntos'],
        ];

        foreach ($juegos as [$nombre, $plataforma, $tipo, $unidad]) {
            Game::firstOrCreate(['name' => $nombre], ['platform' => $plataforma, 'scoring_type' => $tipo, 'unit' => $unidad]);
        }
    }
}
