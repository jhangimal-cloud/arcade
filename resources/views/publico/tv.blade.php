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
        /* Podio a pantalla completa al terminar un torneo */
        .podio{position:fixed;inset:0;z-index:30;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;padding:40px 40px 0;background:radial-gradient(1200px 700px at 50% 20%,var(--glow),var(--bg) 70%),var(--bg);animation:fade .5s ease}
        .podio[hidden]{display:none}
        .podio canvas{position:absolute;inset:0;width:100%;height:100%;pointer-events:none}
        .podio .titulo{position:absolute;top:56px;left:0;right:0;text-align:center}
        .podio .titulo small{display:block;font-family:var(--pixel);font-size:18px;color:var(--gold);letter-spacing:.08em;text-shadow:0 0 24px color-mix(in srgb,var(--gold) 60%,transparent)}
        .podio .titulo b{display:block;font-size:64px;font-weight:800;letter-spacing:-.02em;margin-top:18px}
        .podio .titulo span{display:block;color:var(--muted);font-size:24px;font-weight:600;margin-top:6px}
        .escalones{display:grid;grid-template-columns:repeat(3,minmax(0,380px));align-items:end;gap:26px;position:relative}
        .escalon{display:flex;flex-direction:column;align-items:center;gap:16px}
        .escalon .quien{text-align:center;opacity:0;animation:aparece .6s ease forwards}
        .escalon .quien b{display:block;font-size:40px;font-weight:800;line-height:1.1}
        .escalon .quien b + b{font-size:30px;margin-top:6px}
        .escalon .bloque{width:100%;border-radius:22px 22px 0 0;display:flex;align-items:flex-start;justify-content:center;padding-top:22px;font-family:var(--pixel);font-size:64px;color:var(--on-accent);transform-origin:bottom;transform:scaleY(0);animation:sube .9s cubic-bezier(.2,.9,.3,1.2) forwards}
        .e1 .bloque{height:360px;background:linear-gradient(180deg,var(--gold),color-mix(in srgb,var(--gold) 60%,#000));box-shadow:0 0 80px -10px color-mix(in srgb,var(--gold) 70%,transparent)}
        .e2 .bloque{height:260px;background:linear-gradient(180deg,#e6e9f2,#8d93a6)}
        .e3 .bloque{height:190px;background:linear-gradient(180deg,#ffb27a,#a0582a)}
        .e1 .quien b:first-child{color:var(--gold);text-shadow:0 0 30px color-mix(in srgb,var(--gold) 55%,transparent)}
        .e3 .bloque{animation-delay:.2s}.e3 .quien{animation-delay:1.1s}
        .e2 .bloque{animation-delay:.7s}.e2 .quien{animation-delay:1.6s}
        .e1 .bloque{animation-delay:1.3s}.e1 .quien{animation-delay:2.3s}
        @keyframes sube{to{transform:scaleY(1)}}
        @keyframes aparece{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
        .card.podio-card .fila .nom{font-weight:800}
        @media(prefers-reduced-motion:reduce){.escalon .bloque{transform:none;animation:none}.escalon .quien{opacity:1;animation:none}}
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
    <div class="podio" id="podio" hidden aria-live="polite"><canvas id="confeti"></canvas><div class="titulo"><small>¡Campeón!</small><b id="podio-nombre"></b><span id="podio-juego"></span></div><div class="escalones" id="escalones"></div></div>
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

    // ---- Podio ----
    const DURACION_PODIO = 16000;
    const CLAVE_VISTOS = 'arcade-podios-{{ $event->id }}';
    const leerVistos = () => { try { return JSON.parse(localStorage.getItem(CLAVE_VISTOS) || '[]'); } catch (e) { return []; } };
    const guardarVisto = clave => { try { localStorage.setItem(CLAVE_VISTOS, JSON.stringify([...leerVistos(), clave].slice(-50))); } catch (e) {} };
    const enPantalla = new Set(leerVistos());
    let podioActivo = false;

    function tarjetaPodio(p) {
        const filas = [1, 2, 3].filter(n => p.puestos[n] && p.puestos[n].length).map(n =>
            `<div class="fila p${n}"><div class="pos">${n}</div><div class="nom">${p.puestos[n].map(esc).join(' · ')}</div><div class="marca">${n === 1 ? '🏆' : n === 2 ? '🥈' : '🥉'}</div></div>`).join('');
        return `<div class="card fade podio-card" style="border-color:color-mix(in srgb,var(--gold) 70%,transparent)"><h2>🏆 ${esc(p.nombre)}</h2><div class="plat">Podio · ${esc(p.juego)}</div>${filas}</div>`;
    }

    function confeti(canvas, ms) {
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const ctx = canvas.getContext('2d'), dpr = devicePixelRatio || 1;
        canvas.width = innerWidth * dpr; canvas.height = innerHeight * dpr; ctx.scale(dpr, dpr);
        const css = getComputedStyle(document.documentElement);
        const colores = ['--gold', '--neon', '--violet', '--lime', '--pink'].map(v => css.getPropertyValue(v).trim()).filter(Boolean);
        const piezas = Array.from({ length: 220 }, () => ({
            x: Math.random() * innerWidth, y: -20 - Math.random() * innerHeight, w: 6 + Math.random() * 8, h: 10 + Math.random() * 12,
            vy: 2 + Math.random() * 3.5, vx: -1.5 + Math.random() * 3, giro: Math.random() * Math.PI, vg: -.2 + Math.random() * .4,
            color: colores[Math.floor(Math.random() * colores.length)],
        }));
        const fin = performance.now() + ms;
        (function cuadro(t) {
            ctx.clearRect(0, 0, innerWidth, innerHeight);
            for (const p of piezas) {
                p.x += p.vx; p.y += p.vy; p.giro += p.vg;
                if (p.y > innerHeight + 20 && t < fin - 2500) { p.y = -20; p.x = Math.random() * innerWidth; }
                ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.giro); ctx.fillStyle = p.color; ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h * Math.abs(Math.cos(p.giro))); ctx.restore();
            }
            if (t < fin) requestAnimationFrame(cuadro); else ctx.clearRect(0, 0, innerWidth, innerHeight);
        })(performance.now());
    }

    function anunciarPodio(p) {
        podioActivo = true;
        const capa = document.getElementById('podio');
        document.getElementById('podio-nombre').textContent = p.nombre;
        document.getElementById('podio-juego').textContent = p.juego;
        // Orden en pantalla: 2.º, 1.º, 3.º
        document.getElementById('escalones').innerHTML = [2, 1, 3].map(n => `
            <div class="escalon e${n}"><div class="quien">${(p.puestos[n] || []).map(x => `<b>${esc(x)}</b>`).join('') || '<b style="opacity:.4">—</b>'}</div><div class="bloque">${n}</div></div>`).join('');
        capa.hidden = false;
        confeti(document.getElementById('confeti'), DURACION_PODIO - 1000);
        setTimeout(() => { capa.hidden = true; podioActivo = false; guardarVisto(p.clave); revisarPodios(); }, DURACION_PODIO);
    }

    function revisarPodios() {
        if (podioActivo || !datos || !datos.podios) return;
        const nuevo = datos.podios.find(p => !enPantalla.has(p.clave));
        if (nuevo) { enPantalla.add(nuevo.clave); anunciarPodio(nuevo); }
    }

    function pintar() {
        if (!datos) return;
        revisarPodios();
        document.getElementById('participantes').textContent = datos.participantes;
        document.getElementById('partidas').textContent = datos.partidas;
        document.getElementById('hora').textContent = datos.hora;

        const tarjetas = [...(datos.podios || []).slice().reverse().map(tarjetaPodio), ...datos.torneos.map(tarjetaTorneo), ...datos.juegos.map(tarjetaJuego)];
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
