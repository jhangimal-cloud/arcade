<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/** Mi cuenta: cada operador cambia su propia contraseña. */
class CuentaController extends Controller
{
    public function edit()
    {
        return view('panel.cuenta');
    }

    public function update(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ], [
            'current_password.current_password' => 'La contraseña actual no es correcta.',
            'password.different'                => 'La nueva contraseña tiene que ser distinta de la actual.',
        ], ['current_password' => 'contraseña actual', 'password' => 'nueva contraseña']);

        $usuario = $request->user();
        $usuario->password = $request->input('password');
        $usuario->save();

        // Cierra las sesiones abiertas en otros aparatos: si alguien más conocía
        // la clave anterior, deja de estar dentro.
        Auth::logoutOtherDevices($request->input('password'));
        $request->session()->regenerate();

        return back()->with('status', 'Contraseña cambiada. Las sesiones abiertas en otros aparatos se cerraron.');
    }
}
