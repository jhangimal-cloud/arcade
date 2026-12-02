@extends('layouts.publico')
@section('title', $tournament->name)
@section('content')
<style>
    .cuadro{display:flex;gap:14px;overflow-x:auto;padding-bottom:8px;-webkit-overflow-scrolling:touch}
    .ronda{min-width:200px;display:flex;flex-direction:column;justify-content:space-around;gap:10px}
    .ronda-t{font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);font-weight:700;margin-bottom:4px}
    .cruce{background:rgba(0,0,0,.3);border:1px solid var(--line);border-radius:12px;overflow:hidden}
    .cruce.listo{border-color:color-mix(in srgb,var(--neon) 50%,transparent)}
    .lado{display:flex;justify-content:space-between;align-items:center;padding:9px 12px;font-size:14px;border-bottom:1px solid var(--line)}
    .lado:last-child{border-bottom:none}
    .lado.gana{color:var(--lime);font-weight:800}.lado.pierde{color:var(--muted);text-decoration:line-through}
    .lado .nom{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
</style>
<div class="card">
    <span class="pill">{{ $event->name }}</span>
    <h1 style="margin-top:12px">{{ $tournament->name }}</h1>
    <p>{{ $tournament->game->name }} · {{ $tournament->estadoLegible() }} · {{ $tournament->entries->count() }} inscritos</p>
</div>
@if($tournament->esDuelo())
    <div class="card">
        @if($rondas->isEmpty())
            <p>El cuadro se genera cuando el operador inicie el torneo.</p>
        @else
            @include('partials.cuadro', ['rondas' => $rondas, 'editable' => false])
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
