@extends('layouts.panel')
@section('title', 'Imágenes para redes')
@push('estilos')
<style>
    .imagenes{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:18px}
    .imagen{background:var(--card);border:1px solid var(--line);border-radius:16px;overflow:hidden;display:flex;flex-direction:column;min-width:0}
    .imagen canvas{display:block;width:100%;height:auto;aspect-ratio:1080/1350;background:#000}
    .imagen .pie{padding:12px 14px;display:flex;flex-direction:column;gap:10px}
    .imagen .pie b{font-size:14px}
    .imagen .acciones{display:flex;gap:8px;flex-wrap:wrap}
</style>
@endpush
@section('content')
<div class="head">
    <div><h1>Imágenes para redes</h1><div class="sub">{{ $evento->name }} · formato vertical de Instagram, 1080 × 1350, con la marca de {{ config('arcade.marca') }}</div></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn ghost" href="{{ route('panel.eventos.show', $evento) }}">← Evento</a>
        <a class="btn ghost" href="{{ route('panel.eventos.resultados', $evento) }}">Descargar hoja de resultados</a>
    </div>
</div>

@if($datos['juegos']->isEmpty() && $datos['torneos']->isEmpty())
    <div class="panel"><div class="pb"><p class="sub" style="margin:0">Todavía no hay partidas ni torneos terminados en este evento. Las imágenes aparecen aquí en cuanto se anote la primera partida.</p></div></div>
@else
    <div class="imagenes" id="imagenes"></div>
@endif

<script type="application/json" id="datos-imagenes">@json($datos)</script>
<script>
(async function () {
    const D = JSON.parse(document.getElementById('datos-imagenes').textContent);
    const caja = document.getElementById('imagenes');
    if (!caja) return;
    const W = 1080, H = 1350, C = D.colores;
    // La fuente de píxeles no trae mayúsculas con tilde: los textos en ella van en mayúsculas y minúsculas.
    const PIXEL = '"Press Start 2P", monospace', SANS = 'Inter, system-ui, sans-serif';

    // Mezcla dos colores hex en proporción p (0..1 del primero).
    const hex = h => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16));
    const mezcla = (a, b, p) => { const x = hex(a), y = hex(b); return 'rgb(' + x.map((v, i) => Math.round(v * p + y[i] * (1 - p))).join(',') + ')'; };
    const alfa = (h, a) => { const [r, g, b] = hex(h); return `rgba(${r},${g},${b},${a})`; };
    const tarjeta = mezcla(C.fondo, C.resplandor, .45);
    const texto = mezcla('#ffffff', C.resplandor, .92), suave = mezcla('#ffffff', C.resplandor, .6);

    await Promise.all([document.fonts.load(`32px ${PIXEL}`), document.fonts.load(`800 40px ${SANS}`), document.fonts.load(`600 30px ${SANS}`)]).catch(() => {});
    const logo = await new Promise(res => { if (!D.logo) return res(null); const i = new Image(); i.onload = () => res(i); i.onerror = () => res(null); i.src = D.logo; });

    function ajustar(ctx, txt, max, tam, peso = 800, familia = SANS) {
        let t = tam; do { ctx.font = `${peso} ${t}px ${familia}`; t -= 2; } while (ctx.measureText(txt).width > max && t > 12); return txt;
    }
    function recortar(ctx, txt, max) { if (ctx.measureText(txt).width <= max) return txt; while (txt.length > 1 && ctx.measureText(txt + '…').width > max) txt = txt.slice(0, -1); return txt + '…'; }

    function base(ctx, etiqueta, titulo, subtitulo) {
        ctx.fillStyle = C.fondo; ctx.fillRect(0, 0, W, H);
        const g = ctx.createRadialGradient(W / 2, -120, 40, W / 2, -120, 1100); g.addColorStop(0, C.resplandor); g.addColorStop(1, C.fondo);
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        // Cabecera de marca
        if (logo) { ctx.save(); ctx.beginPath(); ctx.arc(110, 110, 58, 0, Math.PI * 2); ctx.closePath(); ctx.fillStyle = '#fff'; ctx.fill(); ctx.clip(); ctx.drawImage(logo, 52, 52, 116, 116); ctx.restore(); }
        const x0 = logo ? 196 : 60;
        ctx.fillStyle = C.acento; ctx.font = `28px ${PIXEL}`; ctx.textBaseline = 'alphabetic'; ctx.fillText(recortar(ctx, D.marca, W - x0 - 60), x0, 108);
        ctx.fillStyle = suave; ctx.font = `600 22px ${SANS}`; ctx.fillText(recortar(ctx, (D.lema || '').toUpperCase(), W - x0 - 60), x0, 146);
        // Título
        ctx.fillStyle = C.oro; ctx.font = `24px ${PIXEL}`; ctx.fillText(etiqueta, 60, 260);
        ctx.fillStyle = texto; ajustar(ctx, titulo, W - 120, 66); ctx.fillText(titulo, 60, 336);
        if (subtitulo) { ctx.fillStyle = suave; ctx.font = `600 30px ${SANS}`; ctx.fillText(recortar(ctx, subtitulo, W - 120), 60, 386); }
        // Pie
        ctx.fillStyle = alfa('#ffffff', .1); ctx.fillRect(60, H - 110, W - 120, 2);
        ctx.fillStyle = suave; ctx.font = `600 26px ${SANS}`; ctx.fillText(recortar(ctx, D.evento + (D.detalle ? ' · ' + D.detalle : ''), W - 120), 60, H - 58);
    }

    function filaRanking(ctx, y, f, alto = 76) {
        ctx.fillStyle = f.posicion === 1 ? alfa(C.oro, .14) : tarjeta; redondo(ctx, 60, y, W - 120, alto - 12, 18); ctx.fill();
        ctx.fillStyle = f.posicion === 1 ? C.oro : f.posicion === 2 ? '#dfe3ee' : f.posicion === 3 ? '#ffae74' : suave;
        ctx.font = `26px ${PIXEL}`; ctx.textAlign = 'center'; ctx.fillText(String(f.posicion), 120, y + alto / 2 + 6); ctx.textAlign = 'left';
        ctx.fillStyle = f.posicion === 1 ? C.oro : texto; ctx.font = `800 34px ${SANS}`; ctx.fillText(recortar(ctx, f.nombre, 560), 172, y + alto / 2 + 6);
        ctx.fillStyle = C.acento; ctx.font = `800 34px ${SANS}`; ctx.textAlign = 'right'; ctx.fillText(f.marca, W - 90, y + alto / 2 + 6); ctx.textAlign = 'left';
    }

    function redondo(ctx, x, y, w, h, r) { ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r); ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath(); }

    function podio(ctx, p, yBase) {
        const anchos = 280, gap = 30, x1 = (W - anchos * 3 - gap * 2) / 2;
        const datos = [[2, 300, '#dfe3ee', '#8d93a6'], [1, 400, C.oro, mezcla(C.oro, '#000000', .6)], [3, 230, '#ffb27a', '#a0582a']];
        datos.forEach(([n, alto, a, b], i) => {
            const x = x1 + i * (anchos + gap), y = yBase - alto;
            const g = ctx.createLinearGradient(0, y, 0, yBase); g.addColorStop(0, a); g.addColorStop(1, b);
            ctx.fillStyle = g; redondo(ctx, x, y, anchos, alto + 30, 26); ctx.fill();
            ctx.fillStyle = C.texto_acento; ctx.font = `64px ${PIXEL}`; ctx.textAlign = 'center'; ctx.fillText(String(n), x + anchos / 2, y + 96);
            const nombres = (p.podio[n] || []);
            nombres.slice(0, 2).forEach((nom, k) => {
                ctx.fillStyle = n === 1 ? C.oro : texto; ajustar(ctx, nom, anchos + 20, n === 1 ? 40 : 32);
                ctx.fillText(nom, x + anchos / 2, y - 26 - (nombres.length - 1 - k) * 44);
            });
            ctx.textAlign = 'left';
        });
    }

    const piezas = [];

    // 1. Resumen del evento
    piezas.push({ nombre: 'Resumen del evento', archivo: 'resumen', dibujar(ctx) {
        base(ctx, 'Resultados', D.evento, `${D.jugadores} jugadores · ${D.partidas} partidas`);
        let y = 450;
        if (D.torneos.length) {
            ctx.fillStyle = C.acento; ctx.font = `22px ${PIXEL}`; ctx.fillText('Campeones', 60, y); y += 26;
            D.torneos.slice(0, 3).forEach(t => {
                ctx.fillStyle = alfa(C.oro, .12); redondo(ctx, 60, y, W - 120, 84, 18); ctx.fill();
                ctx.fillStyle = C.oro; ctx.font = `800 34px ${SANS}`; ctx.fillText('🏆 ' + recortar(ctx, (t.podio[1] || ['—']).join(' · '), 560), 90, y + 54);
                ctx.fillStyle = suave; ctx.font = `600 26px ${SANS}`; ctx.textAlign = 'right'; ctx.fillText(recortar(ctx, t.nombre, 330), W - 90, y + 52); ctx.textAlign = 'left';
                y += 100;
            });
            y += 30;
        }
        const hueco = H - 140 - y, porJuego = 4 * 58 + 50, cuantos = Math.max(1, Math.min(D.juegos.length, Math.floor(hueco / porJuego)));
        D.juegos.slice(0, cuantos).forEach(j => {
            ctx.fillStyle = C.acento; ctx.font = `20px ${PIXEL}`; ctx.fillText(recortar(ctx, j.nombre, W - 120), 60, y); y += 18;
            j.filas.slice(0, 3).forEach(f => { filaRanking(ctx, y, f, 64); y += 58; });
            y += 46;
        });
    }});

    // 2. Un podio por torneo terminado
    D.torneos.forEach((t, i) => piezas.push({ nombre: 'Podio · ' + t.nombre, archivo: 'podio-' + (i + 1), dibujar(ctx) {
        base(ctx, '¡Campeón!', t.nombre, t.juego + ' · ' + t.formato);
        podio(ctx, t, H - 170);
    }}));

    // 3. Top 10 por juego
    D.juegos.forEach((j, i) => piezas.push({ nombre: 'Ranking · ' + j.nombre, archivo: 'ranking-' + (i + 1), dibujar(ctx) {
        base(ctx, 'Top ' + Math.min(10, j.filas.length), j.nombre, j.plataforma);
        let y = 430; j.filas.slice(0, 10).forEach(f => { filaRanking(ctx, y, f, 76); y += 76; });
    }}));

    const nombreArchivo = p => `${D.archivo}-${p.archivo}.png`;
    const aBlob = canvas => new Promise(res => canvas.toBlob(res, 'image/png'));

    for (const p of piezas) {
        const tarjetaEl = document.createElement('div'); tarjetaEl.className = 'imagen';
        const canvas = document.createElement('canvas'); canvas.width = W; canvas.height = H;
        p.dibujar(canvas.getContext('2d'));
        const pie = document.createElement('div'); pie.className = 'pie';
        pie.innerHTML = `<b></b><div class="acciones"><button class="btn sm" data-accion="descargar">Descargar</button><button class="btn ghost sm" data-accion="compartir" hidden>Compartir</button></div>`;
        pie.querySelector('b').textContent = p.nombre;
        tarjetaEl.append(canvas, pie); caja.append(tarjetaEl);

        pie.querySelector('[data-accion=descargar]').addEventListener('click', async () => {
            const url = URL.createObjectURL(await aBlob(canvas));
            const a = Object.assign(document.createElement('a'), { href: url, download: nombreArchivo(p) });
            document.body.append(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(url), 4000);
        });

        // En el celular, compartir directo a WhatsApp o Instagram.
        const compartir = pie.querySelector('[data-accion=compartir]');
        const prueba = new File([new Blob()], 'x.png', { type: 'image/png' });
        if (navigator.canShare && navigator.canShare({ files: [prueba] })) {
            compartir.hidden = false;
            compartir.addEventListener('click', async () => {
                const archivo = new File([await aBlob(canvas)], nombreArchivo(p), { type: 'image/png' });
                try { await navigator.share({ files: [archivo], title: p.nombre, text: `${D.marca} · ${D.evento}` }); } catch (e) { /* cancelado */ }
            });
        }
    }
})();
</script>
@endsection
