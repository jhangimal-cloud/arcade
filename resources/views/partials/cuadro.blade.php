{{--
    Cuadro de un torneo de duelo, en cualquier formato.
    $torneo · $cruces (Tournament::crucesParaCuadro) · $tablas (tablas de grupos o colección vacía) · $editable
--}}
@php
    $editable ??= false;
    $visibles = $cruces->reject(fn ($m) => $m->vacio());
    $deGrupo  = $visibles->where('llave', 'G')->groupBy('grupo');
    $ganadores = $visibles->where('llave', 'W')->groupBy('round')->sortKeys();
    $perdedores = $visibles->where('llave', 'L')->reject(fn ($m) => $m->descanso())->groupBy('round')->sortKeys();
    $granFinal = $visibles->where('llave', 'F');
    $doble = $torneo->formato === \App\Models\Tournament::DOBLE;
    $pasan = (int) ($torneo->clasifican ?? 0);
@endphp
<style>
    .llave-t{font-family:var(--pixel);font-size:10px;line-height:1.6;color:var(--neon);margin:18px 0 10px}
    .llave-t:first-child{margin-top:0}
    .cuadro{display:flex;gap:16px;overflow-x:auto;padding:4px 0 10px;-webkit-overflow-scrolling:touch}
    .ronda{min-width:210px;display:flex;flex-direction:column;justify-content:space-around;gap:12px}
    .ronda-t{font-size:10.5px;letter-spacing:.1em;text-transform:uppercase;color:var(--ink-3);font-weight:700}
    .cruce{border:1px solid var(--line);border-radius:12px;overflow:hidden;background:rgba(0,0,0,.3)}
    .cruce.listo{border-color:var(--neon);box-shadow:0 0 0 3px color-mix(in srgb,var(--neon) 15%,transparent)}
    .lado{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:9px 12px;font-size:14px;border-bottom:1px solid var(--line)}
    .lado:last-child{border-bottom:none}
    .lado.gana{color:var(--lime);font-weight:800;background:var(--ok-bg)}.lado.pierde{color:var(--ink-3);text-decoration:line-through}
    .lado .nom{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-width:0}
    .ganó{border:1px solid var(--line);background:rgba(255,255,255,.08);color:var(--ink);border-radius:8px;padding:4px 9px;font:inherit;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap}
    .grupos{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px}
    .grupo{border:1px solid var(--line);border-radius:14px;background:rgba(0,0,0,.25);overflow:hidden;min-width:0}
    .grupo-t{padding:10px 14px;font-weight:800;border-bottom:1px solid var(--line)}
    .tabla-grupo{width:100%;border-collapse:collapse;font-size:13.5px}
    .tabla-grupo td{padding:7px 14px;border-bottom:1px solid var(--line);color:var(--ink)}
    .tabla-grupo tr.pasa td:first-child{color:var(--lime);font-weight:800}
    .tabla-grupo .num{text-align:right;font-variant-numeric:tabular-nums;color:var(--ink-3);white-space:nowrap}
    .g-cruce{display:flex;align-items:center;gap:8px;padding:8px 14px;border-top:1px solid var(--line);font-size:13px;flex-wrap:wrap}
    .g-cruce .vs{flex:1;min-width:0}
    .g-cruce b{color:var(--lime)}
</style>

@if($tablas->isNotEmpty())
    <div class="llave-t">Fase de grupos · pasan {{ $pasan }} por grupo</div>
    <div class="grupos">
        @foreach($tablas as $g => $filas)
            <div class="grupo">
                <div class="grupo-t">Grupo {{ chr(64 + $g) }}</div>
                <table class="tabla-grupo">
                    @foreach($filas as $f)
                        <tr class="{{ $f->posicion <= $pasan ? 'pasa' : '' }}"><td style="width:26px">{{ $f->posicion }}</td><td>{{ $f->participant->name }}</td><td class="num">{{ $f->ganados }}V · {{ $f->perdidos }}D</td></tr>
                    @endforeach
                </table>
                @foreach(($deGrupo[$g] ?? collect())->sortBy([['round', 'asc'], ['position', 'asc']]) as $m)
                    <div class="g-cruce">
                        <span class="vs">
                            @if($m->jugado())
                                <b>{{ $m->winner?->name }}</b> le ganó a {{ $m->winner_id === $m->participant1_id ? $m->participant2?->name : $m->participant1?->name }}
                            @else
                                {{ $m->participant1?->name }} vs {{ $m->participant2?->name }}
                            @endif
                        </span>
                        @if($editable && $m->listo())
                            @foreach([$m->participant1, $m->participant2] as $p)
                                <form method="POST" action="{{ route('panel.cruces.resultado', $m) }}">@csrf<input type="hidden" name="winner_id" value="{{ $p->id }}"><button class="ganó" type="submit">Ganó {{ $p->primerNombre() }}</button></form>
                            @endforeach
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
@endif

@if($ganadores->isNotEmpty())
    <div class="llave-t">{{ $doble ? 'Cuadro de ganadores' : ($tablas->isNotEmpty() ? 'Eliminatoria' : 'Cuadro') }}</div>
    @include('partials.cuadro-llave', ['rondas' => $ganadores, 'editable' => $editable])
@elseif($tablas->isNotEmpty() && $pasan > 0)
    <p style="color:var(--ink-3);font-size:13px;margin-top:14px">La eliminatoria se arma sola cuando terminen todos los cruces de grupos.</p>
@endif

@if($perdedores->isNotEmpty())
    <div class="llave-t">Cuadro de perdedores</div>
    @include('partials.cuadro-llave', ['rondas' => $perdedores, 'editable' => $editable])
@endif

@if($granFinal->isNotEmpty())
    <div class="llave-t">Gran final · a un partido</div>
    @include('partials.cuadro-llave', ['rondas' => $granFinal->groupBy('round'), 'editable' => $editable])
@endif
