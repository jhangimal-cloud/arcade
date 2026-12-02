@extends('layouts.publico')
@section('title', 'Mi ficha')
@section('top-right')<form method="POST" action="{{ route('yo.salir') }}">@csrf<button class="btn ghost sm" type="submit">Salir</button></form>@endsection
@section('content')
<div class="card" style="text-align:center">
    <span class="pill">{{ $evento->name }}</span>
    <h1 style="margin-top:12px">{{ $yo->name }}</h1>
    <div class="code">{{ $yo->code }}</div>
    <p>Dicta este código al operador antes de cada partida.</p>
    <div style="margin:14px auto 0;width:150px;height:150px;background:#fff;padding:8px;border-radius:14px">{!! \App\Support\Qr::svg($yo->code, 134) !!}</div>
</div>

@if($estacion && $estacion->event_id === $evento->id)
    <div class="flash">Estás en <b>{{ $estacion->name }}</b> · {{ $estacion->game->name }}. ¡Buena suerte!</div>
@endif

<div class="vivo" aria-live="polite"><span class="punto"></span><span id="vivo-texto">Se actualiza solo mientras juegas</span></div>
<div id="en-vivo" data-url="{{ route('yo.en-vivo') }}" data-segundos="{{ max(5, config('arcade.ficha_segundos')) }}">
    @include('publico.partials.ficha-datos')
</div>
<div id="aviso" class="aviso" role="status" hidden></div>

<a class="btn ghost" href="{{ route('ranking.evento', $evento) }}">Rankings del evento</a>
<style>
    .vivo{display:flex;align-items:center;justify-content:center;gap:8px;font-size:12px;color:var(--muted);margin:0 0 12px}
    .punto{width:8px;height:8px;border-radius:50%;background:var(--lime);box-shadow:0 0 10px var(--lime)}
    .vivo.pausa .punto{background:var(--muted);box-shadow:none}
    .card.sube{animation:sube 2.4s ease-out}
    .card.baja{animation:baja 2.4s ease-out}
    @keyframes sube{0%{box-shadow:0 0 0 2px var(--lime),0 0 40px -6px var(--lime)}100%{box-shadow:0 20px 50px -30px rgba(0,0,0,.9)}}
    @keyframes baja{0%{box-shadow:0 0 0 2px var(--pink),0 0 40px -6px var(--pink)}100%{box-shadow:0 20px 50px -30px rgba(0,0,0,.9)}}
    .aviso{position:fixed;left:50%;transform:translateX(-50%);bottom:calc(18px + env(safe-area-inset-bottom,0px));width:min(480px,calc(100% - 32px));background:var(--bg-2);border:1px solid var(--line);border-radius:14px;padding:13px 16px;font-weight:700;font-size:14.5px;box-shadow:0 20px 40px -16px #000;z-index:20;text-align:center}
    .aviso.sube{border-color:color-mix(in srgb,var(--lime) 55%,transparent);color:var(--lime)}
    .aviso.baja{border-color:color-mix(in srgb,var(--pink) 55%,transparent);color:var(--bad)}
    @media(prefers-reduced-motion:reduce){.card.sube,.card.baja{animation:none}.punto{box-shadow:none}}
</style>
<script>
// Ficha en vivo: vuelve a pedir puestos y marcas cada pocos segundos y los
// cambia en el sitio. Solo con la pantalla visible, para no gastar batería ni
// datos; si se cae la señal, se queda con lo último que tenía.
(function () {
    const caja = document.getElementById('en-vivo');
    if (!caja) return;
    const url = caja.dataset.url, cada = Number(caja.dataset.segundos) * 1000;
    const estado = document.querySelector('.vivo'), texto = document.getElementById('vivo-texto'), aviso = document.getElementById('aviso');
    let timer = null, ocupado = false, avisoTimer = null;

    const puestos = raiz => Object.fromEntries([...raiz.querySelectorAll('[data-juego]')].map(el => [el.dataset.juego, { pos: Number(el.dataset.pos) || null, nombre: el.dataset.nombre }]));

    function avisar(msg, tipo) {
        aviso.textContent = msg; aviso.className = 'aviso ' + tipo; aviso.hidden = false;
        clearTimeout(avisoTimer); avisoTimer = setTimeout(() => aviso.hidden = true, 5000);
    }

    async function refrescar() {
        if (ocupado || document.hidden) return;
        ocupado = true;
        try {
            const r = await fetch(url, { cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (r.status === 401) { location.href = @json(route('recuperar')); return; }
            if (!r.ok) throw new Error(r.status);
            const html = await r.text();
            const antes = puestos(caja);
            const nuevo = document.createElement('div'); nuevo.innerHTML = html;
            const despues = puestos(nuevo);
            caja.replaceChildren(...nuevo.childNodes);

            const mensajes = [];
            for (const [id, d] of Object.entries(despues)) {
                const a = antes[id]?.pos, b = d.pos, el = caja.querySelector(`[data-juego="${id}"]`);
                if (!b || a === b) continue;
                const sube = !a || b < a;
                el?.classList.add(sube ? 'sube' : 'baja');
                mensajes.push([sube ? (a ? `¡Subiste al #${b} en ${d.nombre}!` : `¡Ya estás en el ranking de ${d.nombre}: #${b}!`) : `Te pasaron en ${d.nombre}: ahora vas #${b}`, sube ? 'sube' : 'baja']);
            }
            if (mensajes.length) avisar(...mensajes[0]);
            estado.classList.remove('pausa'); texto.textContent = 'Se actualiza solo mientras juegas';
        } catch (e) {
            estado.classList.add('pausa'); texto.textContent = 'Sin conexión: mostrando lo último';
        } finally { ocupado = false; }
    }

    function arrancar() { clearInterval(timer); timer = setInterval(refrescar, cada); }
    document.addEventListener('visibilitychange', () => { if (!document.hidden) { refrescar(); arrancar(); } });
    arrancar();
})();
</script>
@endsection
