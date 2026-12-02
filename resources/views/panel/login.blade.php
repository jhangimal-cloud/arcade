<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingresar — {{ config('arcade.marca') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root{--bg:#0b0a1a;--card:#1a1740;--line:rgba(255,255,255,.12);--ink:#eceaff;--muted:#9a95c9;--neon:#38f0ff;--violet:#7a5cff;--gold:#ffd23f;--pixel:"Press Start 2P",monospace;--sans:"Inter",system-ui,sans-serif}
        *{box-sizing:border-box}
        body{font-family:var(--sans);background:radial-gradient(1200px 600px at 50% -10%,#2a1f6b 0%,var(--bg) 60%) fixed,var(--bg);color:var(--ink);min-height:100vh;display:grid;place-items:center;margin:0;padding:20px}
        .card{background:var(--card);border:1px solid var(--line);border-radius:22px;padding:32px 28px;width:100%;max-width:380px;box-shadow:0 30px 60px -30px #000}
        .brand{font-family:var(--pixel);font-size:14px;color:var(--neon);text-shadow:0 0 16px rgba(56,240,255,.55);margin:0 0 8px}
        p{color:var(--muted);font-size:13px;margin:0 0 20px;letter-spacing:.14em;text-transform:uppercase}
        label{display:block;font-size:12px;font-weight:700;margin:14px 0 6px;color:var(--muted);letter-spacing:.04em;text-transform:uppercase}
        input{width:100%;border:1px solid var(--line);background:rgba(0,0,0,.35);color:var(--ink);border-radius:12px;padding:13px 12px;font:inherit;font-size:16px;outline:none;color-scheme:dark}
        input:focus{border-color:var(--neon);box-shadow:0 0 0 3px rgba(56,240,255,.18)}
        button{width:100%;margin-top:20px;border:none;border-radius:12px;padding:14px;font:inherit;font-weight:800;font-size:15px;background:linear-gradient(135deg,var(--neon),var(--violet));color:#07071a;cursor:pointer;box-shadow:0 12px 30px -12px rgba(56,240,255,.7)}
        .err{background:rgba(255,63,164,.14);color:#ffb3cb;border:1px solid rgba(255,63,164,.4);border-radius:10px;padding:10px 12px;font-size:13.5px;margin-top:14px}
        .insert{font-family:var(--pixel);font-size:9px;color:var(--gold);text-align:center;margin-top:22px;animation:blink 1.4s steps(2) infinite}
        @keyframes blink{to{opacity:.25}}
        @media(prefers-reduced-motion:reduce){.insert{animation:none}}
    </style>
</head>
<body>
<form class="card" method="POST" action="{{ route('login') }}">
    @csrf
    <h1 class="brand">{{ config('arcade.marca') }}</h1>
    <p>Panel del operador</p>
    <label for="email">Correo</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
    <label for="password">Contraseña</label><input id="password" type="password" name="password" required autocomplete="current-password">
    @error('email')<div class="err">{{ $message }}</div>@enderror
    <button>Entrar</button>
    <div class="insert">PRESS START</div>
</form>
</body>
</html>
