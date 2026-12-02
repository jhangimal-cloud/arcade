<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lo que solo toca el dueño del negocio: alta y baja de operadores. Un
 * operador corriente anota partidas y lleva torneos, pero no decide quién
 * entra al panel.
 */
class SoloAdministrador
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_admin, 403, 'Esta sección es solo para administradores.');

        return $next($request);
    }
}
