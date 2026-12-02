<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') — {{ config('arcade.marca') }}</title>
    @if(config('arcade.logo'))<link rel="icon" type="image/png" href="{{ asset(config('arcade.logo')) }}">@endif
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* Misma estética que ven los jugadores: noche, neón y fuente de píxeles en los títulos. Los datos van en Inter para leerse rápido en la tablet. */
        :root{--line:rgba(255,255,255,.1);--line-2:rgba(255,255,255,.2);--r:16px;--pixel:"Press Start 2P",monospace;--sans:"Inter",system-ui,sans-serif}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:var(--sans);background:radial-gradient(1200px 600px at 50% -10%,var(--glow) 0%,var(--bg) 60%) fixed,var(--bg);color:var(--ink);line-height:1.5;-webkit-font-smoothing:antialiased;min-height:100vh}
        a{color:inherit;text-decoration:none}
        .bar{background:rgba(7,6,24,.85);backdrop-filter:blur(10px);border-bottom:1px solid var(--line);color:var(--ink-2);display:flex;align-items:center;gap:18px;padding:0 22px;height:58px;position:sticky;top:0;z-index:5}
        .bar .brand{font-family:var(--pixel);font-size:12px;color:var(--neon);text-shadow:0 0 14px color-mix(in srgb,var(--neon) 55%,transparent);white-space:nowrap}
        .bar .brand{display:flex;align-items:center;gap:10px}
        .bar .brand img{width:34px;height:34px;border-radius:50%}
        .bar .brand span{color:var(--gold);text-shadow:0 0 14px color-mix(in srgb,var(--gold) 50%,transparent)}
        .bar nav{display:flex;gap:4px;margin-left:10px;overflow-x:auto;min-width:0;scrollbar-width:none}
        .bar nav a{padding:8px 12px;border-radius:9px;font-size:14px;font-weight:600;color:var(--ink-2);white-space:nowrap}
        .bar nav a.on,.bar nav a:hover{background:rgba(255,255,255,.08);color:#fff}
        .bar form{margin-left:auto;flex-shrink:0}.bar form button{background:none;border:none;color:var(--ink-3);font:inherit;font-size:13px;cursor:pointer}
        .main{max-width:1100px;margin:0 auto;padding:26px 20px 60px}
        .head{display:flex;align-items:end;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:22px}
        h1{font-family:var(--pixel);font-size:18px;line-height:1.5;color:#fff;text-shadow:0 0 18px color-mix(in srgb,var(--violet) 60%,transparent);text-wrap:balance}
        .sub{color:var(--ink-2);font-size:14px;margin-top:6px}
        .btn{display:inline-flex;align-items:center;gap:8px;border-radius:11px;font:inherit;font-size:14px;font-weight:800;padding:10px 16px;cursor:pointer;border:1px solid transparent;background:linear-gradient(135deg,var(--neon),color-mix(in srgb,var(--neon) 60%,var(--violet)));color:var(--on-accent);box-shadow:0 10px 24px -12px color-mix(in srgb,var(--neon) 70%,transparent)}
        .btn.ghost{background:rgba(255,255,255,.06);color:var(--ink);border-color:var(--line-2);box-shadow:none}
        .btn.sm{padding:7px 12px;font-size:12.5px}
        .btn.danger{background:linear-gradient(135deg,var(--pink),color-mix(in srgb,var(--pink) 70%,#000));color:#fff;box-shadow:0 10px 24px -12px color-mix(in srgb,var(--pink) 60%,transparent)}
        .btn.ok{background:linear-gradient(135deg,var(--lime),color-mix(in srgb,var(--lime) 70%,#000));color:var(--on-accent);box-shadow:0 10px 24px -12px color-mix(in srgb,var(--lime) 60%,transparent)}
        .btn.block{width:100%;justify-content:center}
        .flash{background:var(--ok-bg);color:var(--ok);border:1px solid color-mix(in srgb,var(--lime) 35%,transparent);border-radius:12px;padding:12px 16px;margin-bottom:16px;font-weight:600;font-size:14px}
        .flash.info{background:color-mix(in srgb,var(--neon) 10%,transparent);color:var(--neon);border-color:color-mix(in srgb,var(--neon) 35%,transparent)}
        .errbox{background:var(--bad-bg);color:var(--bad);border:1px solid color-mix(in srgb,var(--pink) 40%,transparent);border-radius:12px;padding:12px 16px;margin-bottom:14px;font-size:14px}
        .panel{background:linear-gradient(180deg,rgba(255,255,255,.04),rgba(255,255,255,.01)),var(--card);border:1px solid var(--line);border-radius:var(--r);box-shadow:0 24px 50px -34px #000;overflow:hidden;margin-bottom:20px}
        .panel .ph{padding:14px 18px;border-bottom:1px solid var(--line);font-family:var(--pixel);font-size:10.5px;line-height:1.6;color:var(--neon);display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
        .panel .ph .sub{font-family:var(--sans);font-size:12.5px;margin:0;font-weight:500}
        .panel .pb{padding:18px}
        table{width:100%;border-collapse:collapse}
        th{text-align:left;font-size:10.5px;letter-spacing:.1em;text-transform:uppercase;color:var(--ink-3);font-weight:700;padding:11px 18px;border-bottom:1px solid var(--line);background:rgba(0,0,0,.25)}
        td{padding:12px 18px;font-size:14px;border-bottom:1px solid var(--line);color:var(--ink-2);vertical-align:middle}
        tr:last-child td{border-bottom:none}
        td b{color:var(--ink);font-weight:700}
        .pill{display:inline-block;font-size:11.5px;font-weight:700;padding:3px 9px;border-radius:999px;background:rgba(255,255,255,.08);color:var(--ink-2)}
        .pill.ok{background:var(--ok-bg);color:var(--ok)}.pill.warn{background:color-mix(in srgb,var(--gold) 14%,transparent);color:var(--gold)}.pill.bad{background:var(--bad-bg);color:var(--bad)}
        .field{margin-bottom:14px}.field label{display:block;font-size:12px;font-weight:700;margin-bottom:6px;color:var(--ink-2);letter-spacing:.04em;text-transform:uppercase}
        .field input,.field select,.field textarea{width:100%;border:1px solid var(--line-2);border-radius:10px;padding:10px 12px;font:inherit;font-size:14.5px;background:rgba(0,0,0,.35);color:var(--ink);outline:none;color-scheme:dark}
        .field input::placeholder,.field textarea::placeholder{color:var(--ink-3)}
        .field input:focus,.field select:focus,.field textarea:focus{border-color:var(--neon);box-shadow:0 0 0 3px color-mix(in srgb,var(--neon) 18%,transparent)}
        .field select option{background:var(--card-2);color:var(--ink)}
        .row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
        .cols{display:grid;grid-template-columns:2fr 1fr;gap:20px;align-items:start}
        .check{display:flex;align-items:center;gap:8px;font-size:14px;color:var(--ink-2)}
        .check input{accent-color:var(--neon)}
        .code{font-family:var(--pixel);font-size:12px;letter-spacing:.08em;color:var(--gold);text-shadow:0 0 10px color-mix(in srgb,var(--gold) 45%,transparent)}
        .stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px}
        .stat{background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:14px 16px}
        .stat .l{font-size:11px;color:var(--ink-3);font-weight:700;letter-spacing:.08em;text-transform:uppercase}.stat b{font-family:var(--pixel);font-size:20px;line-height:1.6;color:var(--neon);display:block}
        .pop{background:var(--card-2);border:1px solid var(--line-2);border-radius:12px;padding:14px;box-shadow:0 20px 40px -20px #000}
        .tablewrap{overflow-x:auto}
        details summary::-webkit-details-marker{display:none}
        @media(max-width:820px){.cols,.row{grid-template-columns:1fr}.stats{grid-template-columns:1fr 1fr}.bar{gap:10px;padding:0 12px}.bar .brand span{display:none}.bar form button{font-size:0}.bar form button::after{content:'Salir';font-size:13px}h1{font-size:15px}}
    </style>
    @include('partials.tema')
    @stack('estilos')
</head>
<body>
<div class="bar">
    <a class="brand" href="{{ route('panel.eventos.index') }}">@if(config('arcade.logo'))<img src="{{ asset(config('arcade.logo')) }}" alt="">@endif{{ config('arcade.marca') }} <span>▶ PANEL</span></a>
    <nav>
        <a href="{{ route('panel.eventos.index') }}" class="{{ request()->routeIs('panel.eventos.*') || request()->routeIs('panel.torneos.*') || request()->routeIs('panel.participantes.*') ? 'on' : '' }}">Eventos</a>
        <a href="{{ route('panel.juegos.index') }}" class="{{ request()->routeIs('panel.juegos.*') ? 'on' : '' }}">Catálogo de juegos</a>
        @if(auth()->user()->is_admin)
            <a href="{{ route('panel.usuarios.index') }}" class="{{ request()->routeIs('panel.usuarios.*') ? 'on' : '' }}">Usuarios</a>
        @endif
        <a href="{{ route('panel.cuenta.edit') }}" class="{{ request()->routeIs('panel.cuenta.*') ? 'on' : '' }}">Mi cuenta</a>
    </nav>
    <form method="POST" action="{{ route('panel.salir') }}">@csrf<button>Salir · {{ auth()->user()->name }}</button></form>
</div>
<main class="main">
    @if(session('status'))<div class="flash">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="errbox">{{ $errors->first() }}</div>@endif
    @yield('content')
</main>
</body>
</html>
