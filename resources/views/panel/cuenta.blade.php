@extends('layouts.panel')
@section('title', 'Mi cuenta')
@section('content')
<div class="head"><div><h1>Mi cuenta</h1><div class="sub">{{ auth()->user()->name }} · {{ auth()->user()->email }} · {{ auth()->user()->is_admin ? 'Administrador' : 'Operador' }}</div></div></div>

<form method="POST" action="{{ route('panel.cuenta.update') }}" class="panel" style="max-width:520px">
    @csrf @method('PUT')
    <div class="ph">Cambiar contraseña</div>
    <div class="pb">
        <div class="field"><label for="current_password">Contraseña actual</label><input id="current_password" type="password" name="current_password" required autocomplete="current-password"></div>
        <div class="field"><label for="password">Nueva contraseña</label><input id="password" type="password" name="password" required minlength="8" autocomplete="new-password"></div>
        <div class="field"><label for="password_confirmation">Repite la nueva contraseña</label><input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></div>
        <p class="sub" style="margin:0 0 16px">Mínimo 8 caracteres. Al cambiarla se cierran tus sesiones en otros aparatos; en este sigues dentro.</p>
        <button class="btn">Cambiar contraseña</button>
    </div>
</form>
@endsection
