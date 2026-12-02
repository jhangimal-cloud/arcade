<?php

return [
    // Marca que ve el público: la del socio, no la de Invenza. Se cambia en .env.
    'marca'  => env('ARCADE_MARCA', 'Arcade'),
    'lema'   => env('ARCADE_LEMA', 'Consolas y arcade para tu evento'),
    // Logo de la marca, relativo a public/ (p. ej. marca/logo.png). Vacío: solo el nombre.
    'logo'   => env('ARCADE_LOGO'),
    // WhatsApp del negocio para el pie de las pantallas públicas (opcional).
    'whatsapp' => env('ARCADE_WHATSAPP'),
    // Paleta de la marca. Por defecto, el neón original; cada negocio pone la suya en .env,
    // ENTRE COMILLAS: sin ellas, el # se lee como comentario y el valor llega vacío.
    // Un valor vacío cae al color por defecto, para que la app nunca se quede sin colores.
    // Las superficies (tarjetas, fondos secundarios) se derivan de fondo y resplandor.
    'colores' => [
        'acento'       => env('ARCADE_COLOR_ACENTO') ?: '#38f0ff',     // botones, títulos, marcas
        'secundario'   => env('ARCADE_COLOR_SECUNDARIO') ?: '#7a5cff', // degradados y brillos
        'oro'          => env('ARCADE_COLOR_ORO') ?: '#ffd23f',        // primer puesto, códigos
        'exito'        => env('ARCADE_COLOR_EXITO') ?: '#b6ff3f',      // avisos buenos, ganador
        'alerta'       => env('ARCADE_COLOR_ALERTA') ?: '#ff3fa4',     // errores, borrar
        'fondo'        => env('ARCADE_COLOR_FONDO') ?: '#0b0a1a',
        'resplandor'   => env('ARCADE_COLOR_RESPLANDOR') ?: '#2a1f6b', // halo del fondo y tono de las tarjetas
        'texto_acento' => env('ARCADE_COLOR_TEXTO_ACENTO') ?: '#07071a', // texto sobre botones de acento
    ],

    // Segundos entre refrescos de la pantalla de TV.
    'tv_segundos' => (int) env('ARCADE_TV_SEGUNDOS', 12),
    // Minutos que el podio de un torneo recién terminado sigue en la rotación de la TV.
    'podio_minutos' => (int) env('ARCADE_PODIO_MINUTOS', 20),
    // Segundos entre refrescos de la ficha del jugador en su celular.
    'ficha_segundos' => (int) env('ARCADE_FICHA_SEGUNDOS', 15),
];
