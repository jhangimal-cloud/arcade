<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Tournament;
use App\Services\Ranking;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Resultados del evento para llevárselos: una hoja que abre en Excel y unas
 * imágenes listas para subir a redes con la marca del negocio.
 */
class ResultadosController extends Controller
{
    /**
     * CSV con punto y coma y BOM: así Excel en español lo abre en columnas y
     * con las tildes bien, sin pasar por "importar datos".
     */
    public function csv(Event $event, Ranking $ranking): StreamedResponse
    {
        $nombre = 'resultados-'.$event->slug.'.csv';

        return response()->streamDownload(function () use ($event, $ranking) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $fila = fn (array $celdas) => fputcsv($out, $celdas, ';');

            $fila([config('arcade.marca').' · '.$event->name]);
            $fila(['Fecha', $event->starts_at?->format('d/m/Y') ?? '', 'Lugar', $event->venue ?? '']);
            $fila([]);

            $fila(['RANKING POR JUEGO']);
            $fila(['Juego', 'Plataforma', 'Puesto', 'Jugador', 'Código', 'Celular', 'Marca', 'Partidas']);
            foreach ($event->juegos() as $juego) {
                foreach ($ranking->porJuego($event, $juego) as $f) {
                    $fila([
                        $juego->name, $juego->platform, $f->posicion, $f->participant->name, $f->participant->code, $f->participant->phone,
                        $juego->esDuelo() ? "{$f->victorias} victorias, {$f->derrotas} derrotas" : $juego->formatear($f->valor),
                        $f->partidas,
                    ]);
                }
            }

            $fila([]);
            $fila(['TORNEOS']);
            $fila(['Torneo', 'Juego', 'Formato', 'Estado', 'Puesto', 'Jugador', 'Código', 'Celular']);
            foreach ($event->tournaments()->with('game', 'entries.participant')->get() as $t) {
                foreach ($t->entries->sortBy(fn ($e) => $e->final_position ?? PHP_INT_MAX) as $e) {
                    $fila([$t->name, $t->game->name, $t->formatoLegible(), $t->estadoLegible(), $e->final_position ?? '', $e->participant->name, $e->participant->code, $e->participant->phone]);
                }
            }

            fclose($out);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Imágenes para redes: el navegador las dibuja con los datos y la marca, y se descargan o comparten. */
    public function compartir(Event $event, Ranking $ranking)
    {
        $juegos = $event->juegos()->map(fn ($juego) => [
            'nombre'     => $juego->name,
            'plataforma' => $juego->platform,
            'filas'      => $ranking->porJuego($event, $juego)->take(10)->map(fn ($f) => [
                'posicion' => $f->posicion,
                'nombre'   => $f->participant->name,
                'marca'    => $juego->esDuelo() ? "{$f->victorias}V · {$f->derrotas}D" : $juego->formatear($f->valor),
            ])->values(),
        ])->filter(fn ($j) => $j['filas']->isNotEmpty())->values();

        $torneos = $event->tournaments()->where('status', Tournament::FINALIZADO)->with('game')->oldest('finished_at')->get()
            ->map(fn (Tournament $t) => [
                'nombre'  => $t->name,
                'juego'   => $t->game->name,
                'formato' => $t->formatoLegible(),
                'podio'   => $t->podio(),
            ])->values();

        $datos = [
            'marca'     => config('arcade.marca'),
            'lema'      => config('arcade.lema'),
            'logo'      => config('arcade.logo') ? asset(config('arcade.logo')) : null,
            'colores'   => config('arcade.colores'),
            'evento'    => $event->name,
            'detalle'   => collect([$event->starts_at?->format('d/m/Y'), $event->venue])->filter()->implode(' · '),
            'jugadores' => $event->participants()->count(),
            'partidas'  => $event->scores()->count() + $event->matches()->where('status', 'jugado')->whereNotNull('participant1_id')->whereNotNull('participant2_id')->count(),
            'juegos'    => $juegos,
            'torneos'   => $torneos,
            'archivo'   => $event->slug,
        ];

        return view('panel.eventos.compartir', ['evento' => $event, 'datos' => $datos]);
    }
}
