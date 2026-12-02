<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><title>QR — {{ $evento->name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;700;900&display=swap" rel="stylesheet">
    <style>
        body{font-family:"Inter",system-ui,sans-serif;margin:0;color:#111}
        .hoja{page-break-after:always;height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:30px;box-sizing:border-box}
        .logo{width:150px;height:150px;border-radius:50%;margin-bottom:10px}
        .marca{font-size:20px;font-weight:900;letter-spacing:.08em;text-transform:uppercase;color:{{ config('arcade.colores.acento') }}}
        h1{font-size:42px;margin:8px 0 4px;font-weight:900;letter-spacing:-.02em}
        .juego{font-size:26px;font-weight:700;color:#444;margin-bottom:28px}
        .qr{border:6px solid #111;border-radius:28px;padding:18px;display:inline-block}
        .qr svg{width:320px;height:320px}
        .paso{font-size:24px;font-weight:700;margin-top:28px}
        .paso small{display:block;font-size:17px;font-weight:500;color:#555;margin-top:6px}
        .url{font-size:13px;color:#888;margin-top:22px;word-break:break-all}
        .btn{position:fixed;top:14px;right:14px;background:{{ config('arcade.colores.acento') }};color:{{ config('arcade.colores.texto_acento') }};color:#fff;border:none;border-radius:10px;padding:10px 16px;font:inherit;font-weight:700;cursor:pointer}
        @media print{.btn{display:none}}
    </style>
</head>
<body>
<button class="btn" onclick="window.print()">Imprimir</button>
@forelse($evento->stations as $s)
    <div class="hoja">
        @if(config('arcade.logo'))<img class="logo" src="{{ asset(config('arcade.logo')) }}" alt="">@endif
        <div class="marca">{{ config('arcade.marca') }}</div>
        <h1>{{ $s->name }}</h1>
        <div class="juego">{{ $s->game->name }}@if($s->game->platform) · {{ $s->game->platform }}@endif</div>
        <div class="qr">{!! \App\Support\Qr::svg($s->urlQr(), 360) !!}</div>
        <div class="paso">Escanea para registrarte y ver tu puesto<small>Dicta tu código al operador antes de jugar</small></div>
        <div class="url">{{ $s->urlQr() }}</div>
    </div>
@empty
    <div class="hoja"><h1>Sin estaciones</h1><p>Agrega estaciones al evento para generar sus QR.</p></div>
@endforelse
</body>
</html>
