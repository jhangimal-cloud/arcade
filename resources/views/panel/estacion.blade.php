@extends('layouts.panel')
@section('title', $station->name)
@push('estilos')
<style>
    .grande input{font-size:24px!important;padding:16px!important;font-family:var(--pixel)!important;text-align:center;letter-spacing:.1em;text-transform:uppercase}
    .sug{position:relative}.sug ul{position:absolute;left:0;right:0;top:100%;background:var(--card-2);border:1px solid var(--line-2);border-radius:10px;list-style:none;z-index:4;box-shadow:0 20px 40px -20px rgba(0,0,0,.4);display:none;max-height:260px;overflow:auto}
    .sug ul li{padding:10px 14px;cursor:pointer;font-size:15px;border-bottom:1px solid var(--line)}.sug ul li:hover{background:color-mix(in srgb,var(--neon) 12%,transparent)}.sug ul li b{color:var(--gold);margin-right:8px;font-family:var(--pixel);font-size:11px;letter-spacing:.08em}
    .gan{display:grid;grid-template-columns:1fr 1fr;gap:10px}
    .gan label{border:2px solid var(--line-2);border-radius:12px;padding:14px;text-align:center;font-weight:800;cursor:pointer;font-size:16px;background:rgba(0,0,0,.25)}
    .gan input{display:none}.gan input:checked+span{color:var(--ok)}
    .gan label:has(input:checked){border-color:var(--ok);background:var(--ok-bg)}
    .cruce{display:flex;align-items:center;gap:10px;padding:12px 0;border-bottom:1px solid var(--line)}
    .cruce:last-child{border-bottom:none}
    .cruce .vs{flex:1;font-size:15px}.cruce .vs b{font-weight:800}
</style>
@endpush
@section('content')
<div class="head">
    <div><h1>{{ $station->name }}</h1><div class="sub">{{ $juego->name }} · {{ $juego->platform }} · {{ $juego->tipoLegible() }} · {{ $station->event->name }}</div></div>
    <a class="btn ghost" href="{{ route('panel.eventos.show', $station->event) }}">← Evento</a>
</div>
@if($juego->description)<div class="flash info">{{ $juego->description }}</div>@endif

<div class="cols">
    <div>
        @if(! $juego->esDuelo())
            <div class="panel">
                <div class="ph">Anotar partida</div>
                <form method="POST" action="{{ route('panel.estacion.puntaje', $station) }}" class="pb" autocomplete="off">
                    @csrf
                    <div class="field grande sug"><label>Código del jugador</label><input type="text" name="code" id="code" value="{{ old('code') }}" placeholder="A7K3" required data-buscar="{{ route('panel.estacion.buscar', $station) }}" autofocus><ul></ul></div>
                    <div class="field grande"><label>{{ $juego->esTiempo() ? 'Tiempo (1:23.45 o 83.45)' : 'Puntaje' }}</label><input type="text" name="value" value="{{ old('value') }}" inputmode="{{ $juego->esTiempo() ? 'decimal' : 'numeric' }}" placeholder="{{ $juego->esTiempo() ? '1:23.45' : '125000' }}" required></div>
                    @if($torneos->isNotEmpty())
                        <div class="field"><label>Cuenta para el torneo</label>
                            <select name="tournament_id">
                                <option value="">No, partida libre</option>
                                @foreach($torneos as $t)<option value="{{ $t->id }}" @selected(old('tournament_id') == $t->id)>{{ $t->name }}</option>@endforeach
                            </select>
                        </div>
                    @endif
                    <button class="btn ok block" style="font-size:17px;padding:14px">Guardar partida</button>
                </form>
            </div>
        @else
            @if($cruces->isNotEmpty())
                <div class="panel">
                    <div class="ph">Cruces de torneo pendientes</div>
                    <div class="pb">
                        @foreach($cruces as $m)
                            <form method="POST" action="{{ route('panel.estacion.duelo', $station) }}" class="cruce">
                                @csrf
                                <input type="hidden" name="match_id" value="{{ $m->id }}"><input type="hidden" name="code1" value="{{ $m->participant1->code }}"><input type="hidden" name="code2" value="{{ $m->participant2->code }}">
                                <div class="vs"><span class="pill">{{ \App\Models\Tournament::nombreRonda($m->round, $m->tournament->totalRondas()) }}</span><br><b>{{ $m->participant1->name }}</b> vs <b>{{ $m->participant2->name }}</b></div>
                                <button class="btn ghost sm" name="ganador" value="1">Ganó {{ $m->participant1->primerNombre() }}</button>
                                <button class="btn ghost sm" name="ganador" value="2">Ganó {{ $m->participant2->primerNombre() }}</button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endif
            <div class="panel">
                <div class="ph">Anotar duelo libre</div>
                <form method="POST" action="{{ route('panel.estacion.duelo', $station) }}" class="pb" autocomplete="off">
                    @csrf
                    <div class="row">
                        <div class="field grande sug"><label>Jugador 1</label><input type="text" name="code1" value="{{ old('code1') }}" placeholder="A7K3" required data-buscar="{{ route('panel.estacion.buscar', $station) }}"><ul></ul></div>
                        <div class="field grande sug"><label>Jugador 2</label><input type="text" name="code2" value="{{ old('code2') }}" placeholder="M4PX" required data-buscar="{{ route('panel.estacion.buscar', $station) }}"><ul></ul></div>
                    </div>
                    <div class="field"><label>¿Quién ganó?</label>
                        <div class="gan">
                            <label><input type="radio" name="ganador" value="1" required @checked(old('ganador') === '1')><span>Jugador 1</span></label>
                            <label><input type="radio" name="ganador" value="2" @checked(old('ganador') === '2')><span>Jugador 2</span></label>
                        </div>
                    </div>
                    <button class="btn ok block" style="font-size:17px;padding:14px">Guardar duelo</button>
                </form>
            </div>
        @endif

        <div class="panel">
            <div class="ph">Recientes en esta estación</div>
            <div class="tablewrap"><table>
                <tbody>
                @forelse($ultimas as $u)
                    <tr>
                        <td>{{ $u->created_at->format('H:i') }}</td>
                        @if($juego->esDuelo())
                            <td><b>{{ $u->winner?->name }}</b> le ganó a {{ $u->winner_id === $u->participant1_id ? $u->participant2?->name : $u->participant1?->name }}</td>
                        @else
                            <td><span class="code">{{ $u->participant->code }}</span> <b>{{ $u->participant->name }}</b></td><td style="text-align:right"><b>{{ $juego->formatear($u->value) }}</b></td>
                        @endif
                    </tr>
                @empty
                    <tr><td style="text-align:center;padding:18px">Nada anotado todavía.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="panel">
        <div class="ph">Top 5 · {{ $juego->name }}</div>
        <div class="tablewrap"><table>
            <tbody>
            @forelse($top as $f)
                <tr><td style="width:40px"><b>{{ $f->posicion }}</b></td><td><b>{{ $f->participant->name }}</b><br><span style="font-size:12px">{{ $f->partidas }} {{ $juego->esDuelo() ? ($f->partidas === 1 ? 'duelo' : 'duelos') : ($f->partidas === 1 ? 'partida' : 'partidas') }}</span></td><td style="text-align:right"><b>{{ $juego->esDuelo() ? $f->victorias.'V · '.$f->derrotas.'D' : $juego->formatear($f->valor) }}</b></td></tr>
            @empty
                <tr><td style="text-align:center;padding:18px">Sin ranking todavía.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="pb"><a class="btn ghost block" href="{{ route('ranking.juego', [$station->event, $juego]) }}" target="_blank">Ver ranking completo</a></div>
    </div>
</div>

<script>
// Autocompletar de jugadores: escribe parte del código o del nombre y elige.
document.querySelectorAll('.sug input').forEach(input => {
    const lista = input.parentElement.querySelector('ul');
    let t;
    input.addEventListener('input', () => {
        clearTimeout(t);
        const q = input.value.trim();
        if (q.length < 1) { lista.style.display = 'none'; return; }
        t = setTimeout(async () => {
            const r = await fetch(input.dataset.buscar + '?q=' + encodeURIComponent(q), {headers: {Accept: 'application/json'}});
            const items = await r.json();
            lista.innerHTML = items.map(p => `<li data-code="${p.code}"><b>${p.code}</b>${p.name.replace(/</g, '&lt;')}</li>`).join('');
            lista.style.display = items.length ? 'block' : 'none';
        }, 150);
    });
    lista.addEventListener('click', e => {
        const li = e.target.closest('li');
        if (!li) return;
        input.value = li.dataset.code;
        lista.style.display = 'none';
        const siguiente = input.closest('form').querySelector('input[name=value], input[name=code2]');
        if (siguiente && siguiente !== input && !siguiente.value) siguiente.focus();
    });
    input.addEventListener('blur', () => setTimeout(() => lista.style.display = 'none', 200));
});
</script>
@endsection
