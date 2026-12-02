@extends('layouts.panel')
@section('title', 'Nuevo torneo')
@section('content')
<div class="head"><div><h1>Nuevo torneo</h1><div class="sub">{{ $evento->name }}</div></div><a class="btn ghost" href="{{ route('panel.eventos.show', $evento) }}">← Volver</a></div>
<form method="POST" action="{{ route('panel.torneos.store', $evento) }}" class="panel" style="max-width:600px">
    @csrf
    <div class="pb">
        <div class="field"><label>Nombre</label><input type="text" name="name" value="{{ old('name') }}" required placeholder="Torneo de Street Fighter · Reto Pac-Man"></div>
        <div class="field"><label>Juego</label>
            <select name="game_id" id="game_id" required>
                <option value="">Elegir…</option>
                @foreach($juegos as $j)<option value="{{ $j->id }}" data-duelo="{{ $j->esDuelo() ? 1 : 0 }}" @selected(old('game_id') == $j->id)>{{ $j->name }} — {{ $j->tipoLegible() }}</option>@endforeach
            </select>
        </div>

        <div id="solo-duelo" hidden>
            <div class="field"><label for="formato">Formato</label>
                <select name="formato" id="formato">
                    @foreach(\App\Models\Tournament::FORMATOS as $v => $t)<option value="{{ $v }}" @selected(old('formato', 'eliminacion') === $v)>{{ $t }}</option>@endforeach
                </select>
            </div>
            <p class="sub" data-ayuda="eliminacion" style="margin:-6px 0 14px">Quien pierde, sale. El más rápido de jugar.</p>
            <p class="sub" data-ayuda="doble" style="margin:-6px 0 14px" hidden>Nadie queda fuera hasta perder dos veces: hay cuadro de ganadores, cuadro de perdedores y una gran final a un partido.</p>
            <p class="sub" data-ayuda="grupos" style="margin:-6px 0 14px" hidden>Todos contra todos dentro de cada grupo; los mejores pasan a una eliminatoria que se arma sola al terminar los grupos. Todos juegan varias veces.</p>
            <div class="row" id="opciones-grupos" hidden>
                <div class="field"><label for="grupo_tamano">Jugadores por grupo</label>
                    <select name="grupo_tamano" id="grupo_tamano">@foreach(range(3, 8) as $n)<option value="{{ $n }}" @selected((int) old('grupo_tamano', 4) === $n)>{{ $n }}</option>@endforeach</select>
                </div>
                <div class="field"><label for="clasifican">Pasan por grupo</label>
                    <select name="clasifican" id="clasifican"><option value="1" @selected(old('clasifican') == 1)>1, el primero</option><option value="2" @selected((int) old('clasifican', 2) === 2)>2, los dos primeros</option></select>
                </div>
            </div>
        </div>
        <p class="sub" id="ayuda-marcas" style="margin-bottom:14px">Si es de puntaje o tiempo, gana la mejor marca anotada durante el torneo.</p>
        @if($juegos->isEmpty())<div class="errbox">El evento no tiene estaciones con juegos todavía.</div>@endif
        <button class="btn" @disabled($juegos->isEmpty())>Crear torneo</button>
    </div>
</form>
<script>
(function () {
    const juego = document.getElementById('game_id'), formato = document.getElementById('formato');
    const duelo = document.getElementById('solo-duelo'), grupos = document.getElementById('opciones-grupos'), marcas = document.getElementById('ayuda-marcas');
    function pintar() {
        const esDuelo = juego.selectedOptions[0]?.dataset.duelo === '1';
        duelo.hidden = !esDuelo; marcas.hidden = esDuelo;
        grupos.hidden = formato.value !== 'grupos';
        document.querySelectorAll('[data-ayuda]').forEach(p => p.hidden = p.dataset.ayuda !== formato.value);
    }
    juego.addEventListener('change', pintar); formato.addEventListener('change', pintar); pintar();
})();
</script>
@endsection
