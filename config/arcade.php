<?php

return [
    // Marca que ve el público: la del socio, no la de Invenza. Se cambia en .env.
    'marca'  => env('ARCADE_MARCA', 'Arcade'),
    'lema'   => env('ARCADE_LEMA', 'Consolas y arcade para tu evento'),
    // Logo de la marca, relativo a public/ (p. ej. marca/logo.png). Vacío: solo el nombre.
    'logo'   => env('ARCADE_LOGO'),
    // WhatsApp del negocio para el pie de las pantallas públicas (opcional).
    'whatsapp' => env('ARCADE_WHATSAPP'),
    // Segundos entre refrescos de la pantalla de TV.
    'tv_segundos' => (int) env('ARCADE_TV_SEGUNDOS', 12),
    // Segundos entre refrescos de la ficha del jugador en su celular.
    'ficha_segundos' => (int) env('ARCADE_FICHA_SEGUNDOS', 15),
];
