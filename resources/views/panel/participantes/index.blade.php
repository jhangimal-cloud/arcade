@extends('layouts.panel')
@section('title', 'Jugadores')
@section('content')
<div class="head"><div><h1>Jugadores</h1><div class="sub">{{ $evento->name }} · {{ $participantes->total() }} registrados</div></div>
    <a class="btn ghost" href="{{ route('panel.eventos.show', $evento) }}">← Evento</a></div>
<div class="cols">
    <div class="panel">
        <div class="ph">
            <form method="GET" style="display:flex;gap:8px;width:100%"><input type="search" name="q" value="{{ $busqueda }}" placeholder="Nombre, código o celular" style="flex:1;border:1px solid var(--line-2);border-radius:10px;padding:8px 12px;font:inherit;background:rgba(0,0,0,.35);color:var(--ink)"><button class="btn sm">Buscar</button></form>
        </div>
        <div class="tablewrap"><table>
            <thead><tr><th>Código</th><th>Nombre</th><th>Celular</th><th>Partidas</th><th>Registro</th><th></th></tr></thead>
            <tbody>
            @forelse($participantes as $p)
                <tr>
                    <td><span class="code">{{ $p->code }}</span></td>
                    <td><b>{{ $p->name }}</b></td>
                    <td>{{ $p->phone }}</td>
                    <td>{{ $p->scores_count }}</td>
                    <td>{{ $p->created_at->format('H:i') }}</td>
                    <td style="text-align:right"><form method="POST" action="{{ route('panel.participantes.destroy', $p) }}" onsubmit="return confirm('¿Eliminar a {{ $p->name }} y todas sus partidas?')">@csrf @method('DELETE')<button class="btn danger sm">Eliminar</button></form></td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;padding:24px">{{ $busqueda ? 'Nadie coincide con esa búsqueda.' : 'Nadie se ha registrado todavía.' }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="pb">{{ $participantes->links() }}</div>
    </div>
    <div class="panel">
        <div class="ph">Registrar a mano</div>
        <form method="POST" action="{{ route('panel.participantes.store', $evento) }}" class="pb">
            @csrf
            <div class="field"><label>Nombre</label><input type="text" name="name" value="{{ old('name') }}" required></div>
            <div class="field"><label>Celular</label><input type="tel" name="phone" value="{{ old('phone') }}" required></div>
            <button class="btn block">Registrar</button>
            <p class="sub" style="margin-top:10px">Para quien no tiene celular a mano. Después puede entrar con su código y los últimos 4 dígitos del número.</p>
        </form>
    </div>
</div>
@endsection
