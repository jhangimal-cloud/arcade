<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $event->name }} — {{ config('arcade.marca') }}</title>
    @if(config('arcade.logo'))<link rel="icon" type="image/png" href="{{ asset(config('arcade.logo')) }}">@endif
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=Inter:wght@500;700;800&display=swap" rel="stylesheet">
    <style>
        :root{--line:rgba(255,255,255,.1);--pixel:"Press Start 2P",monospace;--sans:"Inter",system-ui,sans-serif}
        *{box-sizing:border-box;margin:0;padding:0}
        html,body{height:100%}
        body{font-family:var(--sans);background:radial-gradient(1400px 700px at 50% -20%,var(--glow) 0%,var(--bg) 60%);color:var(--text);overflow:hidden;cursor:none}
        .top{display:flex;align-items:center;justify-content:space-between;padding:26px 40px 10px}
        .brand{font-family:var(--pixel);font-size:22px;color:var(--neon);text-shadow:0 0 20px color-mix(in srgb,var(--neon) 60%,transparent)}
        .brand-wrap{display:flex;align-items:center;gap:20px}
        .logo{width:84px;height:84px;border-radius:50%;box-shadow:0 0 0 3px rgba(255,255,255,.15),0 0 40px -6px color-mix(in srgb,var(--neon) 45%,transparent)}
        .brand small{display:block;font-family:var(--sans);font-size:16px;color:var(--muted);margin-top:10px;font-weight:600}
        .meta{text-align:right;font-size:18px;color:var(--muted);font-weight:600}
        .meta b{color:var(--text);font-size:30px;display:block}
        .grid{display:grid;grid-template-columns:repeat(var(--cols,3),1fr);gap:22px;padding:20px 40px 40px;height:calc(100vh - 140px)}
        .card{background:var(--card);border:1px solid var(--line);border-radius:26px;padding:24px 26px;display:flex;flex-direction:column;min-height:0;box-shadow:0 30px 60px -40px #000}
        .card h2{font-size:28px;font-weight:800;letter-spacing:-.02em;line-height:1.1}
        .card .plat{color:var(--muted);font-size:15px;font-weight:600;margin:6px 0 14px}
        .fila{display:flex;align-items:center;gap:14px;padding:10px 0;border-bottom:1px solid var(--line);font-size:22px}
        .fila:last-child{border-bottom:none}
        .pos{font-family:var(--pixel);font-size:16px;width:46px;color:var(--muted);text-align:center}
        .p1 .pos{color:var(--gold)}.p1 .nom{color:var(--gold);font-weight:800}
        .nom{flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-weight:700}
        .marca{color:var(--neon);font-weight:800;white-space:nowrap}
        .vacio{color:var(--muted);font-size:20px;padding:20px 0}
        .cruce{display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px solid var(--line);font-size:20px}
        .cruce .r{color:var(--muted);font-size:13px;letter-spacing:.1em;text-transform:uppercase;width:100%}
        .gana{color:var(--lime);font-weight:800}
        .qr{position:fixed;right:40px;bottom:30px;display:flex;align-items:center;gap:14px;color:var(--muted);font-size:15px;font-weight:600}
        .qr .box{background:#fff;padding:6px;border-radius:12px}
        .fade{animation:fade .6s ease}
        @keyframes fade{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
    </style>
    @include('partials.tema')
</head>
<body>
    <div class="top">
        <div class="brand-wrap">
            @if(config('arcade.logo'))<img class="logo" src="{{ asset(config('arcade.logo')) }}" alt="">@endif
            <div class="brand">{{ config('arcade.marca') }}<small>{{ $event->name }}@if($event->venue) · {{ $event->venue }}@endif</small></div>
        </div>
        <div class="meta"><b id="participantes">–</b>jugadores · <span id="partidas">–</span> partidas · <span id="hora"></span></div>
    </div>
    <div class="grid" id="grid"></div>
    <div class="qr"><div><b style="color:var(--text);display:block;font-size:17px">Mira tu puesto</b>Escanea el QR de cualquier consola</div></div>

<script>
(function () {
    const URL_DATOS = @json(route('tv.datos', $event));
    const SEGUNDOS = {{ max(5, config('arcade.tv_segundos')) }};
    const POR_PANTALLA = 3;
    let datos = null, pagina = 0;

    function esc(s){ return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

    function tarjetaJuego(j) {
        const filas = j.filas.length ? j.filas.map(f => `
            <div class="fila p${f.posicion}"><div class="pos">${f.posicion}</div><div class="nom">${esc(f.nombre)}</div><div class="marca">${esc(f.marca)}</div></div>`).join('')
            : '<div class="vacio">Nadie ha jugado todavía. ¡Anímate!</div>';
        return `<div class="card fade"><h2>${esc(j.nombre)}</h2><div class="plat">${esc(j.plataforma ?? '')}</div>${filas}</div>`;
    }

    function tarjetaTorneo(t) {
        let cuerpo;
        if (t.tipo === 'duelo' && t.grupos && t.grupos.length) {
            cuerpo = t.grupos.map(g => `<div class="cruce"><div style="width:100%"><div class="r">${esc(g.grupo)}</div>${g.filas.map(f => `<div style="display:flex;justify-content:space-between;gap:10px"><span>${f.posicion}. ${esc(f.nombre)}</span><span class="marca" style="font-size:17px">${esc(f.marca)}</span></div>`).join('')}</div></div>`).join('');
        } else if (t.tipo === 'duelo') {
            cuerpo = t.cruces.map(c => `<div class="cruce"><div><div class="r">${esc(c.ronda)}</div>
                <span class="${c.ganador === c.p1 ? 'gana' : ''}">${esc(c.p1)}</span> <span style="color:var(--muted)">vs</span> <span class="${c.ganador === c.p2 ? 'gana' : ''}">${esc(c.p2)}</span></div></div>`).join('') || '<div class="vacio">Cuadro en preparación</div>';
        } else {
            cuerpo = t.filas.map(f => `<div class="fila p${f.posicion}"><div class="pos">${f.posicion}</div><div class="nom">${esc(f.nombre)}</div><div class="marca">${esc(f.marca)}</div></div>`).join('') || '<div class="vacio">Aún sin marcas</div>';
        }
        return `<div class="card fade" style="border-color:color-mix(in srgb,var(--gold) 45%,transparent)"><h2>🏆 ${esc(t.nombre)}</h2><div class="plat">Torneo · ${esc(t.juego)}${t.formato ? ' · ' + esc(t.formato) : ''}</div>${cuerpo}</div>`;
    }

    function pintar() {
        if (!datos) return;
        document.getElementById('participantes').textContent = datos.participantes;
        document.getElementById('partidas').textContent = datos.partidas;
        document.getElementById('hora').textContent = datos.hora;

        const tarjetas = [...datos.torneos.map(tarjetaTorneo), ...datos.juegos.map(tarjetaJuego)];
        const grid = document.getElementById('grid');
        if (!tarjetas.length) { grid.innerHTML = '<div class="card"><div class="vacio">El evento aún no tiene juegos.</div></div>'; return; }

        const paginas = Math.ceil(tarjetas.length / POR_PANTALLA);
        pagina = pagina % paginas;
        const visibles = tarjetas.slice(pagina * POR_PANTALLA, pagina * POR_PANTALLA + POR_PANTALLA);
        grid.style.setProperty('--cols', Math.min(POR_PANTALLA, visibles.length));
        grid.innerHTML = visibles.join('');
        pagina++;
    }

    async function cargar() {
        try {
            const r = await fetch(URL_DATOS, {cache: 'no-store'});
            if (r.ok) datos = await r.json();
        } catch (e) { /* sin señal: se sigue mostrando lo último */ }
        pintar();
    }

    cargar();
    setInterval(cargar, SEGUNDOS * 1000);
})();
</script>
</body>
</html>
