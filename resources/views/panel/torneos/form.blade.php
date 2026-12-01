@extends('layouts.panel')
@section('title', 'Nuevo torneo')
@section('content')
<div class="head"><div><h1>Nuevo torneo</h1><div class="sub">{{ $evento->name }}</div></div><a class="btn ghost" href="{{ route('panel.eventos.show', $evento) }}">← Volver</a></div>
<form method="POST" action="{{ route('panel.torneos.store', $evento) }}" class="panel" style="max-width:600px">
    @csrf
    <div class="pb">
        <div class="field"><label>Nombre</label><input type="text" name="name" value="{{ old('name') }}" required placeholder="Torneo de Street Fighter · Reto Pac-Man"></div>
        <div class="field"><label>Juego</label>
            <select name="game_id" required>
                <option value="">Elegir…</option>
                @foreach($juegos as $j)<option value="{{ $j->id }}" @selected(old('game_id') == $j->id)>{{ $j->name }} — {{ $j->tipoLegible() }}</option>@endforeach
            </select>
        </div>
        <p class="sub" style="margin-bottom:14px">Si el juego es de duelo, al iniciar se genera el cuadro de eliminación. Si es de puntaje o tiempo, gana la mejor marca anotada durante el torneo.</p>
        @if($juegos->isEmpty())<div class="errbox">El evento no tiene estaciones con juegos todavía.</div>@endif
        <button class="btn" @disabled($juegos->isEmpty())>Crear torneo</button>
    </div>
</form>
@endsection
