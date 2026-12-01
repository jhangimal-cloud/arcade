@extends('layouts.publico')
@section('title', 'Rankings')
@section('content')
<div class="card">
    <span class="pill">{{ $event->name }}</span>
    <h1 style="margin-top:12px">Rankings</h1>
    @if($event->venue)<p>{{ $event->venue }}</p>@endif
</div>
@forelse($juegos as $j)
    <div class="card">
        <div class="game-head"><h2 style="margin:0">{{ $j->juego->name }}</h2><span class="plat">{{ $j->juego->platform }}</span></div>
        <ul class="list">
            @forelse($j->top as $f)
                <li class="row {{ $yo && $f->participant->id === $yo->id ? 'me' : '' }}">
                    <div class="pos p{{ $f->posicion }}">{{ $f->posicion }}</div>
                    <div class="who"><b>{{ $f->participant->name }}</b><span>{{ $f->partidas }} {{ $j->juego->esDuelo() ? ($f->partidas === 1 ? 'duelo' : 'duelos') : ($f->partidas === 1 ? 'partida' : 'partidas') }}</span></div>
                    <div class="mark">{{ $j->juego->esDuelo() ? $f->victorias.'V · '.$f->derrotas.'D' : $j->juego->formatear($f->valor) }}</div>
                </li>
            @empty
                <li class="row"><div class="who"><span>Nadie ha jugado todavía.</span></div></li>
            @endforelse
        </ul>
        <a class="btn ghost sm" style="margin-top:10px" href="{{ route('ranking.juego', [$event, $j->juego]) }}">Ranking completo</a>
    </div>
@empty
    <div class="card"><p>Sin juegos todavía.</p></div>
@endforelse
@endsection
