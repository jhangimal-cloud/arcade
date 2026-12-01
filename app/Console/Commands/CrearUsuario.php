<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Alta de operadores desde la terminal. No hay registro público ni pantalla
 * de usuarios en el MVP: los operadores son dos o tres personas de confianza.
 */
class CrearUsuario extends Command
{
    protected $signature = 'arcade:usuario {email} {nombre} {--admin}';

    protected $description = 'Crea o actualiza un operador del panel (pide la contraseña).';

    public function handle(): int
    {
        $clave = $this->secret('Contraseña (mínimo 8 caracteres)');

        if (strlen((string) $clave) < 8) {
            $this->error('La contraseña es muy corta.');

            return self::FAILURE;
        }

        $usuario = User::updateOrCreate(
            ['email' => strtolower($this->argument('email'))],
            ['name' => $this->argument('nombre'), 'password' => $clave, 'is_admin' => (bool) $this->option('admin')],
        );

        $this->info("Listo: {$usuario->name} <{$usuario->email}> puede entrar en /panel/ingresar.");

        return self::SUCCESS;
    }
}
