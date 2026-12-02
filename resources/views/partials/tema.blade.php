{{-- Paleta de la marca, desde config('arcade.colores'). Cada layout la incluye después de su propio <style>. --}}
@php($c = config('arcade.colores'))
<style>
    :root{
        --neon:{{ $c['acento'] }};--violet:{{ $c['secundario'] }};--gold:{{ $c['oro'] }};--lime:{{ $c['exito'] }};--pink:{{ $c['alerta'] }};
        --bg:{{ $c['fondo'] }};--glow:{{ $c['resplandor'] }};--on-accent:{{ $c['texto_acento'] }};
        --bg-2:color-mix(in srgb,var(--bg) 70%,var(--glow));
        --card:color-mix(in srgb,var(--bg) 50%,var(--glow));
        --card-2:color-mix(in srgb,var(--bg) 30%,var(--glow));
        --text:color-mix(in srgb,#fff 92%,var(--glow));--ink:var(--text);
        --muted:color-mix(in srgb,#fff 55%,var(--glow));--ink-2:color-mix(in srgb,#fff 62%,var(--glow));--ink-3:color-mix(in srgb,#fff 42%,var(--glow));
        --ok:var(--lime);--ok-bg:color-mix(in srgb,var(--lime) 12%,transparent);
        --bad:color-mix(in srgb,var(--pink) 75%,#fff);--bad-bg:color-mix(in srgb,var(--pink) 14%,transparent);
        color-scheme:dark;
    }
</style>
