@extends('layouts.panel')
@section('title', 'Catálogo de juegos')
@section('content')
<div class="head"><div><h1>Catálogo de juegos</h1><div class="sub">Los juegos disponibles para cualquier evento. El tipo de puntuación decide cómo se ordena el ranking.</div></div></div>
<div class="cols">
    <div class="panel"><div class="tablewrap"><table>
        <thead><tr><th>Juego</th><th>Plataforma</th><th>Puntuación</th><th>En uso</th><th></th></tr></thead>
        <tbody>
        @forelse($juegos as $j)
            <tr>
                <td><b>{{ $j->name }}</b>@unless($j->is_active) <span class="pill bad">Inactivo</span>@endunless</td>
                <td>{{ $j->platform }}</td>
                <td>{{ $j->tipoLegible() }}</td>
                <td>{{ $j->stations_count }} estación(es)</td>
                <td style="text-align:right"><a class="btn ghost sm" href="{{ route('panel.juegos.edit', $j) }}">Editar</a></td>
            </tr>
        @empty
            <tr><td colspan="5" style="text-align:center;padding:24px">Sin juegos todavía.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>

    <div class="panel">
        <div class="ph">{{ $juego->exists ? 'Editar juego' : 'Nuevo juego' }} @if($juego->exists)<a class="btn ghost sm" href="{{ route('panel.juegos.index') }}">Cancelar</a>@endif</div>
        <form method="POST" action="{{ $juego->exists ? route('panel.juegos.update', $juego) : route('panel.juegos.store') }}" class="pb">
            @csrf @if($juego->exists) @method('PUT') @endif
            <div class="field"><label>Nombre</label><input type="text" name="name" value="{{ old('name', $juego->name) }}" required placeholder="Pac-Man"></div>
            <div class="field"><label>Plataforma</label><input type="text" name="platform" value="{{ old('platform', $juego->platform) }}" placeholder="Arcade · PlayStation 5 · Nintendo Switch"></div>
            <div class="field"><label>Tipo de puntuación</label>
                <select name="scoring_type">
                    @foreach(\App\Models\Game::TIPOS as $v => $t)<option value="{{ $v }}" @selected(old('scoring_type', $juego->scoring_type) === $v)>{{ $t }}</option>@endforeach
                </select>
            </div>
            <div class="field"><label>Unidad (solo para puntaje)</label><input type="text" name="unit" value="{{ old('unit', $juego->unit) }}" placeholder="puntos · metros · goles"></div>
            <div class="field"><label>Notas para el operador</label><textarea name="description" rows="2" placeholder="Modo arcade, 1 crédito, dificultad normal…">{{ old('description', $juego->description) }}</textarea></div>
            <label class="check" style="margin-bottom:14px"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $juego->is_active))> Disponible para nuevos eventos</label>
            <button class="btn block">{{ $juego->exists ? 'Guardar cambios' : 'Agregar al catálogo' }}</button>
        </form>
    </div>
</div>
@endsection
