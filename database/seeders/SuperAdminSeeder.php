<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Usuario::where('correo', 'admin@sistema.com')
            ->orWhere('nombre_usuario', 'admin')
            ->first();

        if (! $admin) {
            $admin = new Usuario();
        }

        $admin->nombre = 'Administrador';
        $admin->apellido = 'General';
        $admin->correo = 'admin@sistema.com';
        $admin->nombre_usuario = 'admin';
        $admin->telefono = '5500000000';
        $admin->es_admin = true;
        $admin->esta_restringido = false;
        $admin->motivo_restriccion = null;
        $admin->contrasena = Hash::make('password123');
        $admin->save();
    }
}
