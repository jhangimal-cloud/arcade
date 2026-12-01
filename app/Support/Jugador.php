<?php

namespace App\Support;

use App\Models\Participant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * El participante "con sesión" en este celular: una cookie con su token. Sin
 * contraseña ni correo; en un evento nadie va a crear una cuenta.
 */
class Jugador
{
    private const DIAS = 30;

    public static function actual(Request $request): ?Participant
    {
        $token = $request->cookie(Participant::COOKIE);

        return $token ? Participant::where('token', $token)->first() : null;
    }

    public static function recordar(Participant $p): void
    {
        Cookie::queue(Participant::COOKIE, $p->token, self::DIAS * 24 * 60);
    }

    public static function olvidar(): void
    {
        Cookie::queue(Cookie::forget(Participant::COOKIE));
    }
}
