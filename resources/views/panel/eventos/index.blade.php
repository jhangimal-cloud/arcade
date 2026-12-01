@extends('layouts.panel')
@section('title', 'Eventos')
@section('content')
<div class="head"><div><h1>Eventos</h1><div class="sub">Cada alquiler es un evento con sus estaciones, jugadores y torneos.</div></div>
    <a class="btn" href="{{ route('panel.eventos.create') }}">+ Nuevo evento</a></div>
<div class="panel"><div class="tablewrap"><table>
    <thead><tr><th>Evento</th><th>Fecha</th><th>Estaciones</th><th>Jugadores</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    @forelse($eventos as $e)
        <tr>
            <td><b>{{ $e->name }}</b>@if($e->venue)<br><span style="font-size:12.5px">{{ $e->venue }}</span>@endif</td>
            <td>{{ $e->starts_at?->format('d/m/Y H:i') ?? '—' }}</td>
            <td>{{ $e->stations_count }}</td>
            <td>{{ $e->participants_count }}</td>
            <td><span class="pill {{ $e->status === 'activo' ? 'ok' : ($e->status === 'borrador' ? 'warn' : '') }}">{{ $e->estadoLegible() }}</span></td>
            <td style="text-align:right;white-space:nowrap"><a class="btn ghost sm" href="{{ route('panel.eventos.show', $e) }}">Abrir</a> <a class="btn ghost sm" href="{{ route('tv', $e) }}" target="_blank">TV</a></td>
        </tr>
    @empty
        <tr><td colspan="6" style="text-align:center;padding:30px">Todavía no hay eventos. Crea el primero.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
@endsection
