@extends('layouts.publico')
@section('title', $tournament->name)
@section('content')
<div class="card">
    <span class="pill">{{ $event->name }}</span>
    <h1 style="margin-top:12px">{{ $tournament->name }}</h1>
    <p>{{ $tournament->game->name }} · {{ $tournament->formatoLegible() }} · {{ $tournament->estadoLegible() }} · {{ $tournament->entries->count() }} inscritos</p>
</div>
@if($tournament->esDuelo())
    <div class="card">
        @if($cruces->isEmpty())
            <p>El cuadro se genera cuando el operador inicie el torneo.</p>
        @else
            <div style="--ink:var(--text);--ink-3:var(--muted)">@include('partials.cuadro', ['torneo' => $tournament, 'cruces' => $cruces, 'tablas' => $tablas, 'editable' => false])</div>
        @endif
    </div>
@else
    <div class="card">
        <h2>Clasificación</h2>
        <ul class="list">
            @forelse($tabla as $f)
                <li class="row {{ $yo && $f->participant->id === $yo->id ? 'me' : '' }}">
                    <div class="pos p{{ $f->posicion }}">{{ $f->posicion }}</div>
                    <div class="who"><b>{{ $f->participant->name }}</b><span>{{ $f->partidas }} intentos</span></div>
                    <div class="mark">{{ $tournament->game->formatear($f->valor) }}</div>
                </li>
            @empty
                <li class="row"><div class="who"><span>Aún no hay marcas en el torneo.</span></div></li>
            @endforelse
        </ul>
    </div>
@endif
@if($tournament->finalizado())
    <div class="card">
        <h2>Podio</h2>
        <ul class="list">
            @foreach($tournament->entries->whereNotNull('final_position')->sortBy('final_position')->take(3) as $e)
                <li class="row"><div class="pos p{{ $e->final_position }}">{{ $e->final_position }}</div><div class="who"><b>{{ $e->participant->name }}</b></div></li>
            @endforeach
        </ul>
    </div>
@endif
@endsection
