<?php

use App\Models\Usuario;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('admin:crear', function () {
    $this->info('Crear nuevo Super Administrador');

    $nombre = trim((string) $this->ask('Nombre', 'Administrador'));
    $apellido = trim((string) $this->ask('Apellido', 'Sistema'));
    $correo = trim((string) $this->ask('Correo electrónico', 'admin@sistema.com'));
    $nombreUsuario = trim((string) $this->ask('Nombre de usuario', 'admin'));
    $telefono = trim((string) $this->ask('Teléfono', '5500000000'));
    $contrasena = (string) $this->secret('Contraseña (mínimo 6 caracteres)');

    if ($nombre === '' || $apellido === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $this->error('Nombre, apellido o correo inválidos.');
        return 1;
    }

    if (strlen($nombreUsuario) < 3 || ! preg_match('/^[a-zA-Z0-9_-]+$/', $nombreUsuario)) {
        $this->error('El nombre de usuario debe tener al menos 3 caracteres alfanuméricos o guiones.');
        return 1;
    }

    if (strlen($contrasena) < 6) {
        $this->error('La contraseña debe tener al menos 6 caracteres.');
        return 1;
    }

    if (Usuario::where('correo', $correo)->orWhere('nombre_usuario', $nombreUsuario)->exists()) {
        $this->error('Ya existe un usuario con ese correo o nombre de usuario.');
        return 1;
    }

    $admin = new Usuario();
    $admin->nombre = $nombre;
    $admin->apellido = $apellido;
    $admin->correo = $correo;
    $admin->nombre_usuario = $nombreUsuario;
    $admin->telefono = $telefono;
    $admin->es_admin = true;
    $admin->esta_restringido = false;
    $admin->motivo_restriccion = null;
    $admin->contrasena = Hash::make($contrasena);
    $admin->save();

    $this->info("Super Administrador creado correctamente: {$admin->nombreCompleto()} (@{$admin->nombre_usuario}).");
    return 0;
})->purpose('Crea una cuenta de Super Administrador en la base de datos');
