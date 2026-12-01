<?php

namespace Database\Seeders;

use App\Models\Historial;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SuperAdminSeeder::class);

        $ana = Usuario::create([
            'nombre' => 'Ana',
            'apellido' => 'García',
            'correo' => 'ana@equipo.com',
            'nombre_usuario' => 'anagarcia',
            'telefono' => '5512345678',
            'contrasena' => Hash::make('password123'),
        ]);

        $carlos = Usuario::create([
            'nombre' => 'Carlos',
            'apellido' => 'Pérez',
            'correo' => 'carlos@equipo.com',
            'nombre_usuario' => 'carlosperez',
            'telefono' => '5523456789',
            'contrasena' => Hash::make('password123'),
        ]);

        $maria = Usuario::create([
            'nombre' => 'María',
            'apellido' => 'López',
            'correo' => 'maria@equipo.com',
            'nombre_usuario' => 'marialopez',
            'telefono' => '5534567890',
            'contrasena' => Hash::make('password123'),
        ]);

        $roberto = Usuario::create([
            'nombre' => 'Roberto',
            'apellido' => 'Gómez',
            'correo' => 'roberto@equipo.com',
            'nombre_usuario' => 'robertog',
            'telefono' => '5566778899',
            'contrasena' => Hash::make('password123'),
        ]);
        $roberto->esta_restringido = true;
        $roberto->motivo_restriccion = 'Infracción reiterada a las políticas y normas de convivencia del equipo.';
        $roberto->save();

        $proyectoVentas = Proyecto::create([
            'nombre' => 'Plataforma Web de Ventas',
            'descripcion' => 'Desarrollo del catálogo en línea, carrito de compras y panel administrativo.',
            'estado' => 'en_proceso',
            'encargado_id' => $ana->id,
        ]);

        $proyectoVentas->colaboradores()->attach([$carlos->id, $maria->id]);

        Historial::registrar(
            $proyectoVentas->id,
            $ana->id,
            'Proyecto creado',
            "Creó el proyecto 'Plataforma Web de Ventas' con estado 'En proceso'."
        );
        Historial::registrar(
            $proyectoVentas->id,
            $ana->id,
            'Colaborador agregado',
            'Agregó a Carlos Pérez (@carlosperez) como colaborador del proyecto.'
        );
        Historial::registrar(
            $proyectoVentas->id,
            $ana->id,
            'Colaborador agregado',
            'Agregó a María López (@marialopez) como colaborador del proyecto.'
        );

        Tarea::create([
            'proyecto_id' => $proyectoVentas->id,
            'encargado_id' => $ana->id,
            'nombre' => 'Diseño de base de datos MySQL',
            'descripcion' => 'Crear tablas de productos, pedidos y clientes en MySQL.',
            'estado' => 'finalizado',
            'horas_estimadas' => 4.00,
            'horas_reales' => 3.50,
        ]);

        Tarea::create([
            'proyecto_id' => $proyectoVentas->id,
            'encargado_id' => $carlos->id,
            'nombre' => 'Módulo de autenticación',
            'descripcion' => 'Implementar inicio de sesión y registro con validación de campos.',
            'estado' => 'en_revision',
            'horas_estimadas' => 5.00,
            'horas_reales' => 4.50,
        ]);

        Tarea::create([
            'proyecto_id' => $proyectoVentas->id,
            'encargado_id' => $maria->id,
            'nombre' => 'Vista de catálogo de productos',
            'descripcion' => 'Maquetar tarjetas de productos con filtros y buscador.',
            'estado' => 'en_proceso',
            'horas_estimadas' => 6.00,
        ]);

        Tarea::create([
            'proyecto_id' => $proyectoVentas->id,
            'encargado_id' => null,
            'nombre' => 'Pruebas de integración',
            'descripcion' => 'Validar flujo completo de compra y envío de confirmaciones.',
            'estado' => 'agendado',
            'horas_estimadas' => 3.00,
        ]);

        Historial::registrar(
            $proyectoVentas->id,
            $ana->id,
            'Tarea finalizada',
            "Finalizó la tarea 'Diseño de base de datos MySQL' (Estimado: 4.00 h | Real invertido: 3.50 h)."
        );
        Historial::registrar(
            $proyectoVentas->id,
            $carlos->id,
            'Estado de tarea cambiado',
            "Movió la tarea 'Módulo de autenticación' de 'En proceso' a 'En revisión'."
        );

        $proyectoInventario = Proyecto::create([
            'nombre' => 'Sistema de Inventario',
            'descripcion' => 'Control de entradas, salidas y alertas de stock mínimo en almacén.',
            'estado' => 'agendado',
            'encargado_id' => $carlos->id,
        ]);

        $proyectoInventario->colaboradores()->attach([$ana->id]);

        Historial::registrar(
            $proyectoInventario->id,
            $carlos->id,
            'Proyecto creado',
            "Creó el proyecto 'Sistema de Inventario' con estado 'Agendado'."
        );
        Historial::registrar(
            $proyectoInventario->id,
            $carlos->id,
            'Colaborador agregado',
            'Agregó a Ana García (@anagarcia) como colaborador del proyecto.'
        );

        Tarea::create([
            'proyecto_id' => $proyectoInventario->id,
            'encargado_id' => $carlos->id,
            'nombre' => 'Alta de proveedores',
            'descripcion' => 'Formulario CRUD para registrar y editar proveedores.',
            'estado' => 'agendado',
            'horas_estimadas' => 4.50,
        ]);

        Tarea::create([
            'proyecto_id' => $proyectoInventario->id,
            'encargado_id' => $ana->id,
            'nombre' => 'Reporte mensual de existencias',
            'descripcion' => 'Exportar resumen de entradas y salidas por mes.',
            'estado' => 'en_proceso',
            'horas_estimadas' => 5.50,
        ]);
    }
}
