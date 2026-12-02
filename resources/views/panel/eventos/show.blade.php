@extends('layouts.panel')
@section('title', $evento->name)
@section('content')
<div class="head">
    <div><h1>{{ $evento->name }}</h1><div class="sub">{{ $evento->venue }} {{ $evento->starts_at ? '· '.$evento->starts_at->format('d/m/Y H:i') : '' }} · <span class="pill {{ $evento->status === 'activo' ? 'ok' : 'warn' }}">{{ $evento->estadoLegible() }}</span></div></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn ghost" href="{{ route('panel.eventos.edit', $evento) }}">Editar</a>
        <a class="btn ghost" href="{{ route('panel.eventos.qr', $evento) }}" target="_blank">Imprimir QR</a>
        <a class="btn ghost" href="{{ route('tv', $evento) }}" target="_blank">Pantalla TV</a>
        <a class="btn ghost" href="{{ route('ranking.evento', $evento) }}" target="_blank">Rankings</a>
        <a class="btn ghost" href="{{ route('panel.eventos.compartir', $evento) }}">Imágenes para redes</a>
        <a class="btn ghost" href="{{ route('panel.eventos.resultados', $evento) }}">Resultados (Excel)</a>
    </div>
</div>

<div class="stats">
    <div class="stat"><div class="l">Estaciones</div><b>{{ $evento->stations->count() }}</b></div>
    <div class="stat"><div class="l">Jugadores</div><b>{{ $participantes }}</b></div>
    <div class="stat"><div class="l">Partidas</div><b>{{ $evento->scores()->count() + $evento->matches()->where('status', 'jugado')->count() }}</b></div>
    <div class="stat"><div class="l">Torneos</div><b>{{ $torneos->count() }}</b></div>
</div>

<div class="cols">
    <div>
        <div class="panel">
            <div class="ph">Estaciones <span class="sub">Una por consola o máquina. El QR de cada una va pegado en ella.</span></div>
            <div class="tablewrap"><table>
                <thead><tr><th>Estación</th><th>Juego</th><th>Operador</th><th></th></tr></thead>
                <tbody>
                @forelse($evento->stations as $s)
                    <tr>
                        <td><b>{{ $s->name }}</b>@unless($s->is_active) <span class="pill bad">Inactiva</span>@endunless</td>
                        <td>{{ $s->game->name }}<br><span style="font-size:12px">{{ $s->game->platform }} · {{ $s->game->tipoLegible() }}</span></td>
                        <td><a class="btn ok sm" href="{{ route('panel.estacion', $s) }}">Abrir pantalla</a></td>
                        <td style="text-align:right;white-space:nowrap">
                            <details style="display:inline-block;text-align:left">
                                <summary class="btn ghost sm" style="list-style:none">Editar</summary>
                                <form method="POST" action="{{ route('panel.estaciones.update', $s) }}" class="pop" style="position:absolute;z-index:3;margin-top:6px;width:260px">
                                    @csrf @method('PUT')
                                    <div class="field"><label>Nombre</label><input type="text" name="name" value="{{ $s->name }}" required></div>
                                    <div class="field"><label>Juego</label><select name="game_id">@foreach($juegos as $j)<option value="{{ $j->id }}" @selected($j->id === $s->game_id)>{{ $j->name }}</option>@endforeach</select></div>
                                    <label class="check" style="margin-bottom:10px"><input type="checkbox" name="is_active" value="1" @checked($s->is_active)> Activa</label>
                                    <button class="btn sm">Guardar</button>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('panel.estaciones.destroy', $s) }}" style="display:inline" onsubmit="return confirm('¿Eliminar la estación {{ $s->name }}? El QR impreso dejará de funcionar.')">@csrf @method('DELETE')<button class="btn danger sm">Quitar</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;padding:24px">Agrega la primera estación con el formulario de la derecha.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>

        <div class="panel">
            <div class="ph">Torneos <a class="btn sm" href="{{ route('panel.torneos.create', $evento) }}">+ Nuevo torneo</a></div>
            <div class="tablewrap"><table>
                <thead><tr><th>Torneo</th><th>Juego</th><th>Inscritos</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                @forelse($torneos as $t)
                    <tr>
                        <td><b>{{ $t->name }}</b></td><td>{{ $t->game->name }}</td><td>{{ $t->entries_count }}</td>
                        <td><span class="pill {{ $t->enCurso() ? 'ok' : ($t->enInscripcion() ? 'warn' : '') }}">{{ $t->estadoLegible() }}</span></td>
                        <td style="text-align:right"><a class="btn ghost sm" href="{{ route('panel.torneos.show', $t) }}">Abrir</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;padding:20px">Sin torneos. Crea uno cuando tengas inscritos.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>

    <div>
        <div class="panel">
            <div class="ph">Agregar estación</div>
            <form method="POST" action="{{ route('panel.estaciones.store', $evento) }}" class="pb">
                @csrf
                <div class="field"><label>Nombre</label><input type="text" name="name" value="{{ old('name') }}" placeholder="Arcade 1 · PS5 azul" required></div>
                <div class="field"><label>Juego</label>
                    <select name="game_id" required>
                        <option value="">Elegir…</option>
                        @foreach($juegos as $j)<option value="{{ $j->id }}" @selected(old('game_id') == $j->id)>{{ $j->name }} ({{ $j->platform }})</option>@endforeach
                    </select>
                </div>
                <button class="btn block">Agregar</button>
                <p class="sub" style="margin-top:10px">¿Falta un juego? <a href="{{ route('panel.juegos.index') }}" style="color:var(--neon);font-weight:700">Agrégalo al catálogo</a>.</p>
            </form>
        </div>
        <div class="panel">
            <div class="ph">Jugadores</div>
            <div class="pb">
                <p class="sub" style="margin-bottom:12px">{{ $participantes }} registrados. Busca por nombre o código, o registra a mano a quien no tenga celular.</p>
                <a class="btn ghost block" href="{{ route('panel.participantes.index', $evento) }}">Ver jugadores</a>
            </div>
        </div>
    </div>
</div>
@endsection
