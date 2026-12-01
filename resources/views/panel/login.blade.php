<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingresar — {{ config('arcade.marca') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body{font-family:"Inter",system-ui,sans-serif;background:#17162b;color:#17162b;min-height:100vh;display:grid;place-items:center;margin:0;padding:20px}
        .card{background:#fff;border-radius:20px;padding:30px 28px;width:100%;max-width:380px;box-shadow:0 30px 60px -30px #000}
        h1{font-size:22px;font-weight:800;margin:0 0 4px}p{color:#5a5878;font-size:14px;margin:0 0 20px}
        label{display:block;font-size:12.5px;font-weight:700;margin:12px 0 6px}
        input{width:100%;box-sizing:border-box;border:1px solid rgba(23,22,43,.2);border-radius:10px;padding:11px 12px;font:inherit;font-size:15px}
        button{width:100%;margin-top:18px;border:none;border-radius:11px;padding:12px;font:inherit;font-weight:800;background:#5b3df5;color:#fff;cursor:pointer}
        .err{background:#fbe9e9;color:#b42323;border-radius:10px;padding:10px 12px;font-size:13.5px;margin-top:14px}
    </style>
</head>
<body>
<form class="card" method="POST" action="{{ route('login') }}">
    @csrf
    <h1>{{ config('arcade.marca') }}</h1>
    <p>Panel del operador</p>
    <label>Correo</label><input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
    <label>Contraseña</label><input type="password" name="password" required autocomplete="current-password">
    @error('email')<div class="err">{{ $message }}</div>@enderror
    <button>Entrar</button>
</form>
</body>
</html>
