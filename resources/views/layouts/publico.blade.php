<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Jugadores') — {{ config('arcade.marca') }}</title>
    @if(config('arcade.logo'))<link rel="icon" type="image/png" href="{{ asset(config('arcade.logo')) }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root{--line:rgba(255,255,255,.09);--pixel:"Press Start 2P",monospace;--sans:"Inter",system-ui,sans-serif}
        *{box-sizing:border-box;margin:0;padding:0}
        html{-webkit-text-size-adjust:100%}
        body{font-family:var(--sans);background:radial-gradient(1200px 600px at 50% -10%,var(--glow) 0%,var(--bg) 60%);color:var(--text);min-height:100vh;line-height:1.45;-webkit-font-smoothing:antialiased}
        a{color:inherit;text-decoration:none}
        .wrap{max-width:520px;margin:0 auto;padding:18px 16px 60px}
        .top{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:6px 0 18px}
        .brand{font-family:var(--pixel);font-size:13px;color:var(--neon);text-shadow:0 0 14px color-mix(in srgb,var(--neon) 55%,transparent);letter-spacing:.02em}
        .brand-wrap{display:flex;align-items:center;gap:12px;min-width:0}
        .logo{width:52px;height:52px;border-radius:50%;flex-shrink:0;box-shadow:0 0 0 2px rgba(255,255,255,.12),0 8px 22px -8px rgba(0,0,0,.8)}
        .brand small{display:block;font-family:var(--sans);font-size:11px;color:var(--muted);margin-top:6px;letter-spacing:.14em;text-transform:uppercase}
        .pill{display:inline-block;font-size:11.5px;font-weight:700;padding:5px 10px;border-radius:999px;background:rgba(255,255,255,.08);color:var(--muted);letter-spacing:.04em}
        .card{background:linear-gradient(180deg,rgba(255,255,255,.04),rgba(255,255,255,.01)),var(--card);border:1px solid var(--line);border-radius:20px;padding:20px;margin-bottom:14px;box-shadow:0 20px 50px -30px rgba(0,0,0,.9)}
        h1{font-size:24px;font-weight:800;letter-spacing:-.02em;line-height:1.15}
        h2{font-size:17px;font-weight:700;margin-bottom:10px}
        p{color:var(--muted);font-size:14.5px}
        .code{font-family:var(--pixel);font-size:38px;color:var(--gold);text-shadow:0 0 22px color-mix(in srgb,var(--gold) 55%,transparent);letter-spacing:.12em;text-align:center;padding:16px 0 8px}
        .btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;border:none;border-radius:14px;padding:15px 18px;font-family:var(--sans);font-size:15.5px;font-weight:800;cursor:pointer;background:linear-gradient(135deg,var(--neon),color-mix(in srgb,var(--neon) 60%,var(--violet)));color:var(--on-accent);box-shadow:0 12px 30px -12px color-mix(in srgb,var(--neon) 70%,transparent)}
        .btn.ghost{background:rgba(255,255,255,.07);color:var(--text);box-shadow:none;border:1px solid var(--line)}
        .btn.sm{padding:10px 14px;font-size:13.5px;width:auto;display:inline-flex}
        .field{margin-bottom:14px}.field label{display:block;font-size:12.5px;font-weight:700;color:var(--muted);margin-bottom:6px;letter-spacing:.04em;text-transform:uppercase}
        .field input{width:100%;border:1px solid var(--line);background:rgba(0,0,0,.35);color:var(--text);border-radius:13px;padding:14px;font-size:17px;font-family:var(--sans);outline:none}
        .field input:focus{border-color:var(--neon);box-shadow:0 0 0 3px color-mix(in srgb,var(--neon) 18%,transparent)}
        .flash{background:color-mix(in srgb,var(--lime) 12%,transparent);border:1px solid color-mix(in srgb,var(--lime) 35%,transparent);color:var(--lime);border-radius:14px;padding:12px 14px;font-weight:600;font-size:14px;margin-bottom:14px}
        .err{background:color-mix(in srgb,var(--pink) 12%,transparent);border:1px solid color-mix(in srgb,var(--pink) 40%,transparent);color:var(--bad);border-radius:14px;padding:12px 14px;font-size:14px;margin-bottom:14px}
        .list{list-style:none}
        .row{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--line)}
        .row:last-child{border-bottom:none}
        .pos{font-family:var(--pixel);font-size:13px;width:34px;color:var(--muted);text-align:center}
        .pos.p1{color:var(--gold)}.pos.p2{color:#dcdcff}.pos.p3{color:#ffa060}
        .row .who{flex:1;min-width:0}.row .who b{display:block;font-size:15px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.row .who span{font-size:12px;color:var(--muted)}
        .row .mark{font-weight:800;font-size:15px;color:var(--neon);white-space:nowrap}
        .row.me{background:color-mix(in srgb,var(--gold) 8%,transparent);margin:0 -12px;padding:12px;border-radius:12px;border-bottom:none}
        .stat{display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-top:12px}
        .stat div{background:rgba(0,0,0,.3);border-radius:12px;padding:10px;text-align:center}
        .stat b{display:block;font-size:20px;font-weight:800;color:var(--text)}.stat span{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.06em}
        .game-head{display:flex;justify-content:space-between;align-items:baseline;gap:10px;margin-bottom:6px}
        .game-head .plat{font-size:12px;color:var(--muted)}
        .foot{text-align:center;color:var(--muted);font-size:12px;margin-top:24px}
        .foot a{color:var(--neon)}
    </style>
    @include('partials.tema')
</head>
<body>
<div class="wrap">
    <div class="top">
        <a class="brand-wrap" href="{{ route('yo') }}">
            @if(config('arcade.logo'))<img class="logo" src="{{ asset(config('arcade.logo')) }}" alt="">@endif
            <span class="brand">{{ config('arcade.marca') }}<small>{{ config('arcade.lema') }}</small></span>
        </a>
        @yield('top-right')
    </div>
    @if(session('status'))<div class="flash">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
    @yield('content')
    <div class="foot">
        @if(config('arcade.whatsapp'))<a href="https://wa.me/{{ preg_replace('/\D/', '', config('arcade.whatsapp')) }}" target="_blank" rel="noopener">WhatsApp</a> · @endif
        <a href="{{ route('recuperar') }}">Entrar con mi código</a>
    </div>
</div>
</body>
</html>
