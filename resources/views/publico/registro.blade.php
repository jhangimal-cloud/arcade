@extends('layouts.publico')
@section('title', 'Regístrate')
@section('content')
<div class="card">
    <span class="pill">{{ $station->event->name }}</span>
    <h1 style="margin:12px 0 6px">¡A jugar {{ $station->game->name }}!</h1>
    <p>Estás en <b style="color:var(--text)">{{ $station->name }}</b>. Regístrate una vez y guarda tu puesto en cada juego del evento.</p>
</div>
<div class="card">
    <form method="POST" action="{{ route('qr.registrar', $station->token) }}">
        @csrf
        <div class="field"><label>Tu nombre</label><input type="text" name="name" value="{{ old('name') }}" placeholder="Cómo quieres aparecer en el ranking" required autocomplete="name" maxlength="80"></div>
        <div class="field"><label>Tu celular</label><input type="tel" name="phone" value="{{ old('phone') }}" placeholder="6000-0000" required autocomplete="tel" inputmode="tel"></div>
        <p style="font-size:12.5px;margin-bottom:14px">El celular es solo para que no se duplique tu registro y puedas recuperar tu ficha. No se muestra a nadie.</p>
        <button class="btn">Registrarme</button>
    </form>
</div>
<p style="text-align:center;font-size:13px">¿Ya te registraste en este evento? <a href="{{ route('recuperar') }}" style="color:var(--neon);font-weight:700">Entra con tu código</a></p>
@endsection
