@extends('layouts.panel')
@section('title', 'Usuarios')
@section('content')
<div class="head"><div><h1>Usuarios</h1><div class="sub">Quién puede entrar al panel. Los operadores anotan partidas y llevan torneos; los administradores además gestionan usuarios.</div></div></div>
<div class="cols">
    <div class="panel"><div class="tablewrap"><table>
        <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th></th></tr></thead>
        <tbody>
        @foreach($usuarios as $u)
            <tr>
                <td><b>{{ $u->name }}</b>@if($u->is(auth()->user())) <span class="pill">Tú</span>@endif</td>
                <td>{{ $u->email }}</td>
                <td><span class="pill {{ $u->is_admin ? 'warn' : '' }}">{{ $u->is_admin ? 'Administrador' : 'Operador' }}</span></td>
                <td style="text-align:right;white-space:nowrap">
                    <a class="btn ghost sm" href="{{ route('panel.usuarios.edit', $u) }}">Editar</a>
                    @unless($u->is(auth()->user()))
                        <details style="display:inline-block;text-align:left;position:relative">
                            <summary class="btn danger sm" style="list-style:none">Quitar</summary>
                            <form method="POST" action="{{ route('panel.usuarios.destroy', $u) }}" class="pop" style="position:absolute;right:0;z-index:3;margin-top:6px;width:240px;white-space:normal">
                                @csrf @method('DELETE')
                                <p class="sub" style="margin:0 0 10px">{{ $u->name }} no podrá volver a entrar. Lo que anotó se conserva.</p>
                                <button class="btn danger sm block">Sí, quitar acceso</button>
                            </form>
                        </details>
                    @endunless
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div></div>

    <div class="panel">
        <div class="ph">{{ $usuario->exists ? 'Editar usuario' : 'Nuevo usuario' }} @if($usuario->exists)<a class="btn ghost sm" href="{{ route('panel.usuarios.index') }}">Cancelar</a>@endif</div>
        <form method="POST" action="{{ $usuario->exists ? route('panel.usuarios.update', $usuario) : route('panel.usuarios.store') }}" class="pb" autocomplete="off">
            @csrf @if($usuario->exists) @method('PUT') @endif
            <div class="field"><label for="name">Nombre</label><input id="name" type="text" name="name" value="{{ old('name', $usuario->name) }}" required maxlength="80"></div>
            <div class="field"><label for="email">Correo</label><input id="email" type="email" name="email" value="{{ old('email', $usuario->email) }}" required></div>
            <div class="field"><label for="password">{{ $usuario->exists ? 'Nueva contraseña (vacío la conserva)' : 'Contraseña' }}</label><input id="password" type="password" name="password" minlength="8" autocomplete="new-password" @required(! $usuario->exists)></div>
            <div class="field"><label for="password_confirmation">Repite la contraseña</label><input id="password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" @required(! $usuario->exists)></div>
            <label class="check" style="margin-bottom:16px"><input type="checkbox" name="is_admin" value="1" @checked(old('is_admin', $usuario->is_admin))> Administrador (puede gestionar usuarios)</label>
            <button class="btn block">{{ $usuario->exists ? 'Guardar cambios' : 'Crear usuario' }}</button>
            @unless($usuario->exists)<p class="sub" style="margin-top:10px">Pásale la contraseña por un canal privado. Podrá cambiarla en Mi cuenta.</p>@endunless
        </form>
    </div>
</div>
@endsection
