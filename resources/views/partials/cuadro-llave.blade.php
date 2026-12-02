{{-- Columnas de una llave del cuadro. $rondas: cruces agrupados por ronda. --}}
<div class="cuadro">
    @foreach($rondas as $cruces)
        <div class="ronda">
            <div class="ronda-t">{{ $cruces->first()->etiqueta() }}</div>
            @foreach($cruces->sortBy('position') as $m)
                <div class="cruce {{ $m->jugado() ? 'jugado' : ($m->listo() ? 'listo' : '') }}">
                    @foreach([1 => $m->participant1, 2 => $m->participant2] as $lado => $p)
                        <div class="lado {{ $p && $m->winner_id === $p->id ? 'gana' : '' }} {{ $m->jugado() && $p && $m->winner_id !== $p->id ? 'pierde' : '' }}">
                            <span class="nom">{{ $p?->name ?? ($m->jugado() || $m->{'slot'.$lado.'_cerrado'} ? 'Descanso' : 'Por definir') }}</span>
                            @if($editable && $m->listo() && $p)
                                <form method="POST" action="{{ route('panel.cruces.resultado', $m) }}">@csrf<input type="hidden" name="winner_id" value="{{ $p->id }}"><button class="ganó" type="submit" title="Marcar ganador">Ganó</button></form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endforeach
</div>
