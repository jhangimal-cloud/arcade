{{-- Cuadro de eliminación. $rondas: colección agrupada por ronda. $editable: muestra los botones de resultado. --}}
@php($total = $rondas->keys()->max() ?? 0)
<div class="cuadro">
    @foreach($rondas as $numero => $cruces)
        <div class="ronda">
            <div class="ronda-t">{{ \App\Models\Tournament::nombreRonda($numero, $total) }}</div>
            @foreach($cruces as $m)
                <div class="cruce {{ $m->jugado() ? 'jugado' : ($m->listo() ? 'listo' : '') }}">
                    @foreach([1 => $m->participant1, 2 => $m->participant2] as $lado => $p)
                        <div class="lado {{ $p && $m->winner_id === $p->id ? 'gana' : '' }} {{ $m->jugado() && $p && $m->winner_id !== $p->id ? 'pierde' : '' }}">
                            <span class="nom">{{ $p?->name ?? ($m->jugado() ? 'Descanso' : 'Por definir') }}</span>
                            @if(($editable ?? false) && $m->listo() && $p)
                                <form method="POST" action="{{ route('panel.cruces.resultado', $m) }}">@csrf<input type="hidden" name="winner_id" value="{{ $p->id }}"><button type="submit" title="Marcar ganador">Ganó</button></form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endforeach
</div>
