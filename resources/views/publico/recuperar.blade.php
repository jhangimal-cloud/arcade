@extends('layouts.publico')
@section('title', 'Entrar')
@section('content')
<div class="card">
    <h1>Entra con tu código</h1>
    <p style="margin:8px 0 16px">Si cambiaste de celular o cerraste tu ficha, escribe el código de 4 letras que te dieron y tu celular.</p>
    <form method="POST" action="{{ route('recuperar.enviar') }}">
        @csrf
        <div class="field"><label>Código</label><input type="text" name="code" value="{{ old('code') }}" maxlength="4" placeholder="A7K3" style="text-transform:uppercase;font-family:var(--pixel);font-size:22px;letter-spacing:.2em;text-align:center" autocomplete="off" required></div>
        <div class="field"><label>Celular</label><input type="tel" name="phone" value="{{ old('phone') }}" placeholder="6000-0000" inputmode="tel" required></div>
        <button class="btn">Ver mi ficha</button>
    </form>
</div>
<p style="text-align:center;font-size:13px">¿Primera vez? Escanea el QR de cualquier consola del evento para registrarte.</p>
@endsection
