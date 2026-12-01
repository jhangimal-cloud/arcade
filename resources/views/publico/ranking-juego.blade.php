@extends('layouts.publico')
@section('title', $game->name)
@section('content')
<div class="card">
    <span class="pill">{{ $event->name }}</span>
    <div class="game-head" style="margin-top:12px"><h1>{{ $game->name }}</h1><span class="plat">{{ $game->platform }}</span></div>
    <p>{{ $game->tipoLegible() }} · {{ $tabla->count() }} {{ $tabla->count() === 1 ? 'jugador' : 'jugadores' }}</p>
</div>
<div class="card">
    <ul class="list">
        @forelse($tabla as $f)
            <li class="row {{ $yo && $f->participant->id === $yo->id ? 'me' : '' }}">
                <div class="pos p{{ $f->posicion }}">{{ $f->posicion }}</div>
                <div class="who"><b>{{ $f->participant->name }}</b><span>{{ $f->partidas }} {{ $game->esDuelo() ? ($f->partidas === 1 ? 'duelo' : 'duelos') : ($f->partidas === 1 ? 'partida' : 'partidas') }}</span></div>
                <div class="mark">{{ $game->esDuelo() ? $f->victorias.'V · '.$f->derrotas.'D' : $game->formatear($f->valor) }}</div>
            </li>
        @empty
            <li class="row"><div class="who"><span>Nadie ha jugado todavía. ¡Sé el primero!</span></div></li>
        @endforelse
    </ul>
</div>
<a class="btn ghost" href="{{ route('ranking.evento', $event) }}">← Todos los juegos</a>
@endsection
