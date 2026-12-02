<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Operadores y administradores del panel. Las dos reglas que importan:
 * nadie se borra ni se quita el rol a sí mismo, y siempre queda al menos un
 * administrador. Sin eso, un clic de más deja el panel sin dueño y solo se
 * arregla desde el servidor.
 */
class UsuarioController extends Controller
{
    public function index()
    {
        $usuarios = User::orderByDesc('is_admin')->orderBy('name')->get();

        return view('panel.usuarios.index', ['usuarios' => $usuarios, 'usuario' => new User(['is_admin' => false])]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'name'     => ['required', 'string', 'max:80'],
            'email'    => ['required', 'email', 'max:160', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'is_admin' => ['nullable', 'boolean'],
        ], [], $this->nombres());

        User::create([
            'name'     => trim($datos['name']),
            'email'    => strtolower(trim($datos['email'])),
            'password' => $datos['password'],
            'is_admin' => $request->boolean('is_admin'),
        ]);

        return redirect()->route('panel.usuarios.index')->with('status', "{$datos['name']} ya puede entrar al panel.");
    }

    public function edit(User $user)
    {
        $usuarios = User::orderByDesc('is_admin')->orderBy('name')->get();

        return view('panel.usuarios.index', ['usuarios' => $usuarios, 'usuario' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $datos = $request->validate([
            'name'     => ['required', 'string', 'max:80'],
            'email'    => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'is_admin' => ['nullable', 'boolean'],
        ], [], $this->nombres());

        $esAdmin = $request->boolean('is_admin');

        if ($user->is_admin && ! $esAdmin) {
            if ($user->is($request->user())) {
                return back()->withErrors(['is_admin' => 'No puedes quitarte a ti mismo el rol de administrador.'])->withInput();
            }
            if (User::where('is_admin', true)->count() <= 1) {
                return back()->withErrors(['is_admin' => 'Tiene que quedar al menos un administrador.'])->withInput();
            }
        }

        $user->fill([
            'name'     => trim($datos['name']),
            'email'    => strtolower(trim($datos['email'])),
            'is_admin' => $esAdmin,
        ]);

        // Vacío conserva la contraseña: editar el nombre no tiene por qué cambiarla.
        if (filled($datos['password'] ?? null)) {
            $user->password = $datos['password'];
        }

        $user->save();

        return redirect()->route('panel.usuarios.index')->with('status', "Datos de {$user->name} guardados.");
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['usuario' => 'No puedes eliminar tu propio usuario.']);
        }

        if ($user->is_admin && User::where('is_admin', true)->count() <= 1) {
            return back()->withErrors(['usuario' => 'Tiene que quedar al menos un administrador.']);
        }

        $nombre = $user->name;
        $user->delete();

        return redirect()->route('panel.usuarios.index')->with('status', "{$nombre} ya no puede entrar al panel. Las partidas que anotó se conservan.");
    }

    private function nombres(): array
    {
        return ['name' => 'nombre', 'email' => 'correo', 'password' => 'contraseña', 'is_admin' => 'administrador'];
    }
}
