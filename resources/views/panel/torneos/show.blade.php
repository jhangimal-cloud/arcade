@extends('layouts.panel')
@section('title', $torneo->name)
@push('estilos')
<style>
    .cuadro{display:flex;gap:16px;overflow-x:auto;padding:4px 0 10px}
    .ronda{min-width:220px;display:flex;flex-direction:column;justify-content:space-around;gap:12px}
    .ronda-t{font-family:var(--pixel);font-size:9px;letter-spacing:.06em;text-transform:uppercase;color:var(--ink-3)}
    .cruce{border:1px solid var(--line-2);border-radius:12px;overflow:hidden;background:rgba(0,0,0,.3)}
    .cruce.listo{border-color:var(--neon);box-shadow:0 0 0 3px color-mix(in srgb,var(--neon) 15%,transparent)}
    .lado{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:9px 12px;font-size:14px;border-bottom:1px solid var(--line)}
    .lado:last-child{border-bottom:none}
    .lado.gana{color:var(--lime);font-weight:800;background:var(--ok-bg)}.lado.pierde{color:var(--ink-3);text-decoration:line-through}
    .lado form button{border:1px solid var(--line-2);background:rgba(255,255,255,.08);color:var(--ink);border-radius:8px;padding:4px 9px;font:inherit;font-size:12px;font-weight:700;cursor:pointer}
    .lado .nom{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
</style>
@endpush
@section('content')
<div class="head">
    <div><h1>{{ $torneo->name }}</h1><div class="sub">{{ $torneo->game->name }} · {{ $torneo->game->tipoLegible() }} · <span class="pill {{ $torneo->enCurso() ? 'ok' : ($torneo->enInscripcion() ? 'warn' : '') }}">{{ $torneo->estadoLegible() }}</span></div></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn ghost" href="{{ route('panel.eventos.show', $torneo->event) }}">← Evento</a>
        <a class="btn ghost" href="{{ route('torneo.ver', [$torneo->event, $torneo]) }}" target="_blank">Vista pública</a>
        @if($torneo->enInscripcion())
            <form method="POST" action="{{ route('panel.torneos.iniciar', $torneo) }}" onsubmit="return confirm('¿Iniciar el torneo con {{ $torneo->entries->count() }} inscritos? Ya no se podrán agregar más.')">@csrf<button class="btn ok">Iniciar torneo</button></form>
        @endif
        @if($torneo->enCurso() && ! $torneo->esDuelo())
            <form method="POST" action="{{ route('panel.torneos.finalizar', $torneo) }}" onsubmit="return confirm('¿Finalizar y fijar los puestos?')">@csrf<button class="btn">Finalizar</button></form>
        @endif
        <form method="POST" action="{{ route('panel.torneos.destroy', $torneo) }}" onsubmit="return confirm('¿Eliminar el torneo? Se pierden el cuadro y las marcas anotadas con él.')">@csrf @method('DELETE')<button class="btn danger">Eliminar</button></form>
    </div>
</div>

@if($torneo->esDuelo() && ! $torneo->enInscripcion())
    <div class="panel"><div class="ph">Cuadro</div><div class="pb">@include('partials.cuadro', ['rondas' => $rondas, 'editable' => $torneo->enCurso()])</div></div>
@endif

<div class="cols">
    <div class="panel">
        <div class="ph">Inscritos ({{ $torneo->entries->count() }})</div>
        <div class="tablewrap"><table>
            <thead><tr><th>#</th><th>Jugador</th><th>Código</th>@if($torneo->finalizado())<th>Puesto</th>@endif<th></th></tr></thead>
            <tbody>
            @forelse($torneo->entries as $e)
                <tr>
                    <td>{{ $e->seed }}</td><td><b>{{ $e->participant->name }}</b></td><td><span class="code">{{ $e->participant->code }}</span></td>
                    @if($torneo->finalizado())<td>{{ $e->final_position ? '#'.$e->final_position : '—' }}</td>@endif
                    <td style="text-align:right">@if($torneo->enInscripcion())<form method="POST" action="{{ route('panel.torneos.quitar', [$torneo, $e->participant]) }}">@csrf @method('DELETE')<button class="btn ghost sm">Quitar</button></form>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center;padding:20px">Nadie inscrito. Elige jugadores de la lista de la derecha.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        @if(! $torneo->esDuelo() && ! $torneo->enInscripcion())
            <div class="ph" style="border-top:1px solid var(--line)">Clasificación del torneo</div>
            <div class="tablewrap"><table>
                <tbody>
                @forelse($tabla as $f)
                    <tr><td style="width:40px"><b>{{ $f->posicion }}</b></td><td><b>{{ $f->participant->name }}</b> <span style="font-size:12px">{{ $f->partidas }} intentos</span></td><td style="text-align:right"><b>{{ $torneo->game->formatear($f->valor) }}</b></td></tr>
                @empty
                    <tr><td style="text-align:center;padding:18px">Aún sin marcas. Anótalas desde la pantalla de la estación eligiendo este torneo, o aquí a la derecha.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        @endif
    </div>

    <div>
        @if($torneo->enInscripcion())
            <div class="panel">
                <div class="ph">Inscribir jugadores</div>
                <form method="POST" action="{{ route('panel.torneos.inscribir', $torneo) }}" class="pb">
                    @csrf
                    @if($candidatos->isEmpty())
                        <p class="sub">Todos los registrados ya están inscritos, o nadie se ha registrado todavía.</p>
                    @else
                        <div style="max-height:380px;overflow:auto;border:1px solid var(--line);border-radius:10px;padding:6px 10px;margin-bottom:12px;background:rgba(0,0,0,.25)">
                            @foreach($candidatos as $c)
                                <label class="check" style="padding:6px 0"><input type="checkbox" name="participants[]" value="{{ $c->id }}"> <span class="code">{{ $c->code }}</span> {{ $c->name }}</label>
                            @endforeach
                        </div>
                        <button class="btn block">Inscribir seleccionados</button>
                    @endif
                </form>
            </div>
        @elseif($torneo->enCurso() && ! $torneo->esDuelo())
            <div class="panel">
                <div class="ph">Anotar marca del torneo</div>
                <form method="POST" action="{{ route('panel.torneos.puntaje', $torneo) }}" class="pb">
                    @csrf
                    <div class="field"><label>Jugador</label><select name="participant_id" required>@foreach($torneo->entries as $e)<option value="{{ $e->participant_id }}">{{ $e->participant->code }} · {{ $e->participant->name }}</option>@endforeach</select></div>
                    <div class="field"><label>{{ $torneo->game->esTiempo() ? 'Tiempo (1:23.45)' : 'Puntaje' }}</label><input type="text" name="value" required></div>
                    <button class="btn ok block">Guardar</button>
                </form>
            </div>
        @endif
        @if($torneo->finalizado())
            <div class="panel"><div class="ph">Podio</div><div class="pb">
                @foreach($torneo->entries->whereNotNull('final_position')->sortBy('final_position')->take(3) as $e)
                    <div style="display:flex;gap:10px;padding:8px 0;font-size:16px"><b style="width:30px">{{ $e->final_position }}</b> {{ $e->participant->name }}</div>
                @endforeach
            </div></div>
        @endif
    </div>
</div>
@endsection
