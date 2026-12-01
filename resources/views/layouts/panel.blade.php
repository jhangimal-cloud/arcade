<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') — {{ config('arcade.marca') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root{--bg:#f4f4fb;--paper:#fff;--ink:#17162b;--ink-2:#5a5878;--ink-3:#8f8daa;--line:rgba(23,22,43,.1);--line-2:rgba(23,22,43,.18);--brand:#5b3df5;--brand-2:#38c8ff;--ok:#1f8a4c;--ok-bg:#e7f6ec;--bad:#b42323;--bad-bg:#fbe9e9;--r:16px;--sans:"Inter",system-ui,sans-serif}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:var(--sans);background:var(--bg);color:var(--ink);line-height:1.5;-webkit-font-smoothing:antialiased}
        a{color:inherit;text-decoration:none}
        .bar{background:var(--ink);color:#d8d6ee;display:flex;align-items:center;gap:18px;padding:0 22px;height:56px;position:sticky;top:0;z-index:5}
        .bar .brand{font-weight:800;color:#fff;letter-spacing:-.01em}
        .bar .brand span{background:linear-gradient(135deg,var(--brand-2),var(--brand));-webkit-background-clip:text;background-clip:text;color:transparent}
        .bar nav{display:flex;gap:4px;margin-left:10px}
        .bar nav a{padding:8px 12px;border-radius:9px;font-size:14px;font-weight:600;color:#c4c1e0}
        .bar nav a.on,.bar nav a:hover{background:rgba(255,255,255,.1);color:#fff}
        .bar form{margin-left:auto}.bar form button{background:none;border:none;color:#a9a6c8;font:inherit;font-size:13px;cursor:pointer}
        .main{max-width:1100px;margin:0 auto;padding:26px 20px 60px}
        .head{display:flex;align-items:end;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:20px}
        h1{font-size:26px;font-weight:800;letter-spacing:-.02em}
        .sub{color:var(--ink-2);font-size:14px;margin-top:2px}
        .btn{display:inline-flex;align-items:center;gap:8px;border-radius:11px;font:inherit;font-size:14px;font-weight:700;padding:10px 16px;cursor:pointer;border:1px solid transparent;background:var(--brand);color:#fff}
        .btn.ghost{background:var(--paper);color:var(--ink);border-color:var(--line-2)}
        .btn.sm{padding:7px 12px;font-size:12.5px}.btn.danger{background:var(--bad)}.btn.ok{background:var(--ok)}.btn.block{width:100%;justify-content:center}
        .flash{background:var(--ok-bg);color:var(--ok);border:1px solid #c8e6d3;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-weight:600;font-size:14px}
        .errbox{background:var(--bad-bg);color:var(--bad);border:1px solid #efc9c9;border-radius:12px;padding:12px 16px;margin-bottom:14px;font-size:14px}
        .panel{background:var(--paper);border:1px solid var(--line);border-radius:var(--r);box-shadow:0 10px 30px -22px rgba(23,22,43,.4);overflow:hidden;margin-bottom:20px}
        .panel .ph{padding:14px 18px;border-bottom:1px solid var(--line);font-weight:700;font-size:15px;display:flex;justify-content:space-between;align-items:center;gap:10px}
        .panel .pb{padding:18px}
        table{width:100%;border-collapse:collapse}
        th{text-align:left;font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:var(--ink-3);font-weight:700;padding:11px 18px;border-bottom:1px solid var(--line);background:#fafafe}
        td{padding:12px 18px;font-size:14px;border-bottom:1px solid var(--line);color:var(--ink-2);vertical-align:middle}
        tr:last-child td{border-bottom:none}
        td b{color:var(--ink);font-weight:700}
        .pill{display:inline-block;font-size:11.5px;font-weight:700;padding:3px 9px;border-radius:999px;background:#ecebf7;color:var(--ink-2)}
        .pill.ok{background:var(--ok-bg);color:var(--ok)}.pill.warn{background:#fff4dc;color:#8a5a00}.pill.bad{background:var(--bad-bg);color:var(--bad)}
        .field{margin-bottom:14px}.field label{display:block;font-size:12.5px;font-weight:700;margin-bottom:6px}
        .field input,.field select,.field textarea{width:100%;border:1px solid var(--line-2);border-radius:10px;padding:10px 12px;font:inherit;font-size:14.5px;background:var(--paper);outline:none}
        .field input:focus,.field select:focus,.field textarea:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(91,61,245,.15)}
        .row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
        .cols{display:grid;grid-template-columns:2fr 1fr;gap:20px;align-items:start}
        .check{display:flex;align-items:center;gap:8px;font-size:14px;color:var(--ink-2)}
        .code{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-weight:800;letter-spacing:.1em;color:var(--brand)}
        .stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px}
        .stat{background:var(--paper);border:1px solid var(--line);border-radius:var(--r);padding:14px 16px}
        .stat .l{font-size:12px;color:var(--ink-2);font-weight:600}.stat b{font-size:26px;font-weight:800;display:block}
        .tablewrap{overflow-x:auto}
        @media(max-width:820px){.cols,.row{grid-template-columns:1fr}.stats{grid-template-columns:1fr 1fr}.bar nav{display:none}}
    </style>
    @stack('estilos')
</head>
<body>
<div class="bar">
    <a class="brand" href="{{ route('panel.eventos.index') }}">{{ config('arcade.marca') }} <span>Panel</span></a>
    <nav>
        <a href="{{ route('panel.eventos.index') }}" class="{{ request()->routeIs('panel.eventos.*') || request()->routeIs('panel.torneos.*') || request()->routeIs('panel.participantes.*') ? 'on' : '' }}">Eventos</a>
        <a href="{{ route('panel.juegos.index') }}" class="{{ request()->routeIs('panel.juegos.*') ? 'on' : '' }}">Catálogo de juegos</a>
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
