<?php

use App\Http\Controllers\Panel;
use App\Http\Controllers\ParticipanteController;
use App\Http\Controllers\QrController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\TorneoPublicoController;
use App\Http\Controllers\TvController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Público: lo que abre la gente en su celular y la pantalla del evento
|--------------------------------------------------------------------------
*/
Route::get('/', fn () => redirect()->route('recuperar'))->name('home');

Route::get('/qr/{station:token}', [QrController::class, 'mostrar'])->name('qr.mostrar');
Route::post('/qr/{station:token}', [QrController::class, 'registrar'])->middleware('throttle:20,1')->name('qr.registrar');

Route::get('/yo', [ParticipanteController::class, 'yo'])->name('yo');
Route::get('/yo/en-vivo', [ParticipanteController::class, 'enVivo'])->middleware('throttle:60,1')->name('yo.en-vivo');
Route::get('/entrar', [ParticipanteController::class, 'recuperarForm'])->name('recuperar');
Route::post('/entrar', [ParticipanteController::class, 'recuperar'])->middleware('throttle:10,1')->name('recuperar.enviar');
Route::post('/yo/salir', [ParticipanteController::class, 'salir'])->name('yo.salir');

Route::get('/e/{event:slug}', [RankingController::class, 'evento'])->name('ranking.evento');
Route::get('/e/{event:slug}/juego/{game:slug}', [RankingController::class, 'juego'])->name('ranking.juego');
Route::get('/e/{event:slug}/torneo/{tournament}', [TorneoPublicoController::class, 'ver'])->name('torneo.ver');
Route::get('/e/{event:slug}/tv', [TvController::class, 'pantalla'])->name('tv');
Route::get('/e/{event:slug}/tv.json', [TvController::class, 'datos'])->name('tv.datos');

/*
|--------------------------------------------------------------------------
| Panel del operador
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/panel/ingresar', [Panel\AuthController::class, 'mostrar'])->name('login');
    Route::post('/panel/ingresar', [Panel\AuthController::class, 'entrar'])->middleware('throttle:10,1');
});

Route::middleware('auth')->prefix('panel')->name('panel.')->group(function () {
    Route::post('salir', [Panel\AuthController::class, 'salir'])->name('salir');
    Route::get('/', fn () => redirect()->route('panel.eventos.index'))->name('inicio');

    Route::resource('eventos', Panel\EventController::class)->except('destroy')->parameters(['eventos' => 'event']);
    Route::get('eventos/{event}/qr', [Panel\StationController::class, 'qr'])->name('eventos.qr');
    Route::get('eventos/{event}/resultados.csv', [Panel\ResultadosController::class, 'csv'])->name('eventos.resultados');
    Route::get('eventos/{event}/compartir', [Panel\ResultadosController::class, 'compartir'])->name('eventos.compartir');
    Route::post('eventos/{event}/estaciones', [Panel\StationController::class, 'store'])->name('estaciones.store');
    Route::put('estaciones/{station}', [Panel\StationController::class, 'update'])->name('estaciones.update');
    Route::delete('estaciones/{station}', [Panel\StationController::class, 'destroy'])->name('estaciones.destroy');

    Route::get('eventos/{event}/participantes', [Panel\ParticipantController::class, 'index'])->name('participantes.index');
    Route::post('eventos/{event}/participantes', [Panel\ParticipantController::class, 'store'])->name('participantes.store');
    Route::delete('participantes/{participant}', [Panel\ParticipantController::class, 'destroy'])->name('participantes.destroy');

    // La tablet del operador.
    Route::get('estacion/{station}', [Panel\EstacionController::class, 'pantalla'])->name('estacion');
    Route::get('estacion/{station}/buscar', [Panel\EstacionController::class, 'buscar'])->name('estacion.buscar');
    Route::post('estacion/{station}/puntaje', [Panel\EstacionController::class, 'puntaje'])->name('estacion.puntaje');
    Route::post('estacion/{station}/duelo', [Panel\EstacionController::class, 'duelo'])->name('estacion.duelo');

    Route::get('juegos', [Panel\GameController::class, 'index'])->name('juegos.index');
    Route::post('juegos', [Panel\GameController::class, 'store'])->name('juegos.store');
    Route::get('juegos/{game}', [Panel\GameController::class, 'edit'])->name('juegos.edit');
    Route::put('juegos/{game}', [Panel\GameController::class, 'update'])->name('juegos.update');

    Route::get('eventos/{event}/torneos/nuevo', [Panel\TournamentController::class, 'create'])->name('torneos.create');
    Route::post('eventos/{event}/torneos', [Panel\TournamentController::class, 'store'])->name('torneos.store');
    Route::get('torneos/{tournament}', [Panel\TournamentController::class, 'show'])->name('torneos.show');
    Route::post('torneos/{tournament}/inscribir', [Panel\TournamentController::class, 'inscribir'])->name('torneos.inscribir');
    Route::delete('torneos/{tournament}/inscritos/{participant}', [Panel\TournamentController::class, 'quitar'])->name('torneos.quitar');
    Route::post('torneos/{tournament}/iniciar', [Panel\TournamentController::class, 'iniciar'])->name('torneos.iniciar');
    Route::post('torneos/{tournament}/puntaje', [Panel\TournamentController::class, 'puntaje'])->name('torneos.puntaje');
    Route::post('torneos/{tournament}/finalizar', [Panel\TournamentController::class, 'finalizar'])->name('torneos.finalizar');
    Route::post('torneos/{tournament}/podio', [Panel\TournamentController::class, 'podio'])->name('torneos.podio');
    Route::delete('torneos/{tournament}', [Panel\TournamentController::class, 'destroy'])->name('torneos.destroy');
    Route::post('cruces/{match}/resultado', [Panel\TournamentController::class, 'resultado'])->name('cruces.resultado');

    // Cada uno, su contraseña.
    Route::get('mi-cuenta', [Panel\CuentaController::class, 'edit'])->name('cuenta.edit');
    Route::put('mi-cuenta', [Panel\CuentaController::class, 'update'])->middleware('throttle:10,1')->name('cuenta.update');

    // Quién entra al panel: solo administradores.
    Route::middleware('admin')->group(function () {
        Route::get('usuarios', [Panel\UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('usuarios', [Panel\UsuarioController::class, 'store'])->name('usuarios.store');
        Route::get('usuarios/{user}', [Panel\UsuarioController::class, 'edit'])->name('usuarios.edit');
        Route::put('usuarios/{user}', [Panel\UsuarioController::class, 'update'])->name('usuarios.update');
        Route::delete('usuarios/{user}', [Panel\UsuarioController::class, 'destroy'])->name('usuarios.destroy');
    });
});
