{{-- Lo que cambia mientras se juega. La ficha lo vuelve a pedir cada pocos segundos. --}}
<div class="card" data-resumen>
    <div class="stat" style="margin-top:0">
        @php($totalPartidas = $juegos->sum(fn ($j) => $j->fila?->partidas ?? 0))
        <div><b>{{ $totalPartidas }}</b><span>{{ $totalPartidas === 1 ? 'partida' : 'partidas' }}</span></div>
        <div><b>{{ $juegos->filter(fn ($j) => $j->fila && $j->fila->posicion === 1)->count() }}</b><span>primeros puestos</span></div>
        <div><b>{{ $torneos->count() }}</b><span>{{ $torneos->count() === 1 ? 'torneo' : 'torneos' }}</span></div>
    </div>
</div>

@forelse($juegos as $j)
    <div class="card" data-juego="{{ $j->juego->id }}" data-nombre="{{ $j->juego->name }}" data-pos="{{ $j->fila?->posicion }}">
        <div class="game-head"><h2 style="margin:0">{{ $j->juego->name }}</h2><span class="plat">{{ $j->juego->platform }}</span></div>
        @if($j->fila)
            <div class="stat" style="margin-top:8px">
                <div><b style="color:var(--gold)">#{{ $j->fila->posicion }}</b><span>de {{ $j->total }}</span></div>
                <div><b style="color:var(--neon);font-size:16px">{{ $j->juego->esDuelo() ? $j->fila->victorias.'V · '.$j->fila->derrotas.'D' : $j->juego->formatear($j->fila->valor) }}</b><span>{{ $j->juego->esDuelo() ? 'duelos' : 'tu mejor marca' }}</span></div>
                <div><b>{{ $j->fila->partidas }}</b><span>{{ $j->fila->partidas === 1 ? 'partida' : 'partidas' }}</span></div>
            </div>
            @if($j->lider && $j->lider->participant->id !== $yo->id)
                <p style="font-size:12.5px;margin-top:10px">Líder: <b style="color:var(--text)">{{ $j->lider->participant->name }}</b> con {{ $j->juego->esDuelo() ? $j->lider->victorias.' victorias' : $j->juego->formatear($j->lider->valor) }}.</p>
            @elseif($j->lider)
                <p style="font-size:12.5px;margin-top:10px;color:var(--gold)">¡Vas primero! Defiende el puesto.</p>
            @endif
        @else
            <p>Todavía no jugaste este juego. {{ $j->total > 0 ? "Ya hay {$j->total} en el ranking." : 'Sé el primero en el ranking.' }}</p>
        @endif
        <a class="btn ghost sm" style="margin-top:12px" href="{{ route('ranking.juego', [$evento, $j->juego]) }}">Ver ranking completo</a>
    </div>
@empty
    <div class="card"><p>El evento todavía no tiene juegos cargados.</p></div>
@endforelse

@if($torneos->isNotEmpty())
    <div class="card">
        <h2>Mis torneos</h2>
        <ul class="list">
            @foreach($torneos as $e)
                <li class="row">
                    <div class="who"><b>{{ $e->tournament->name }}</b><span>{{ $e->tournament->game->name }} · {{ $e->tournament->estadoLegible() }}</span></div>
                    <div class="mark">{{ $e->final_position ? '#'.$e->final_position : '' }}</div>
                    <a class="btn ghost sm" href="{{ route('torneo.ver', [$evento, $e->tournament]) }}">Ver</a>
                </li>
            @endforeach
        </ul>
    </div>
@endif
