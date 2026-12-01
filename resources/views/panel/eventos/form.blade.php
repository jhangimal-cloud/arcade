@extends('layouts.panel')
@section('title', $evento->exists ? 'Editar evento' : 'Nuevo evento')
@section('content')
<div class="head"><div><h1>{{ $evento->exists ? 'Editar evento' : 'Nuevo evento' }}</h1></div>
    <a class="btn ghost" href="{{ $evento->exists ? route('panel.eventos.show', $evento) : route('panel.eventos.index') }}">← Volver</a></div>
<form method="POST" action="{{ $evento->exists ? route('panel.eventos.update', $evento) : route('panel.eventos.store') }}" class="panel" style="max-width:640px">
    @csrf @if($evento->exists) @method('PUT') @endif
    <div class="pb">
        <div class="field"><label>Nombre del evento</label><input type="text" name="name" value="{{ old('name', $evento->name) }}" required placeholder="Cumpleaños de Lucas · Fiesta de fin de año ACME"></div>
        <div class="field"><label>Lugar</label><input type="text" name="venue" value="{{ old('venue', $evento->venue) }}" placeholder="Salón, dirección o empresa"></div>
        <div class="row">
            <div class="field"><label>Inicio</label><input type="datetime-local" name="starts_at" value="{{ old('starts_at', $evento->starts_at?->format('Y-m-d\TH:i')) }}"></div>
            <div class="field"><label>Fin</label><input type="datetime-local" name="ends_at" value="{{ old('ends_at', $evento->ends_at?->format('Y-m-d\TH:i')) }}"></div>
        </div>
        <div class="field"><label>Estado</label>
            <select name="status">
                @foreach(['borrador' => 'Borrador (los QR no funcionan todavía)', 'activo' => 'Activo (se puede registrar y jugar)', 'finalizado' => 'Finalizado (solo consulta)'] as $v => $t)
                    <option value="{{ $v }}" @selected(old('status', $evento->status) === $v)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn">Guardar</button>
    </div>
</form>
@endsection
