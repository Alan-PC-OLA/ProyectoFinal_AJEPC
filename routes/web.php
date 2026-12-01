<?php

use App\Http\Controllers\AdministracionController;
use App\Http\Controllers\AutenticacionController;
use App\Http\Controllers\ProyectoController;
use App\Http\Controllers\TareaController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Ruta inicial
Route::get('/', function () {
    if (! Auth::check()) {
        return redirect('/login');
    }

    return Auth::user()->esSuperUsuario() ? redirect('/admin') : redirect('/proyectos');
});

// Rutas para visitantes (sin sesión iniciada)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AutenticacionController::class, 'mostrarLogin'])->name('login');
    Route::post('/login', [AutenticacionController::class, 'iniciarSesion']);
    Route::get('/registro', [AutenticacionController::class, 'mostrarRegistro']);
    Route::post('/registro', [AutenticacionController::class, 'registrar']);
});

// Rutas protegidas
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AutenticacionController::class, 'cerrarSesion']);

    // Consulta y gestión de perfil propio de usuarios
    Route::get('/usuarios', [UsuarioController::class, 'index']);
    Route::get('/usuarios/{id}', [UsuarioController::class, 'show']);
    Route::get('/usuarios/{id}/edit', [UsuarioController::class, 'edit']);
    Route::put('/usuarios/{id}', [UsuarioController::class, 'update']);
    Route::delete('/usuarios/{id}', [UsuarioController::class, 'destroy']);

    // CRUD de proyectos, estado, colaboradores e historial
    Route::get('/proyectos', [ProyectoController::class, 'index']);
    Route::get('/proyectos/create', [ProyectoController::class, 'create']);
    Route::post('/proyectos', [ProyectoController::class, 'store']);
    Route::get('/proyectos/{id}', [ProyectoController::class, 'show']);
    Route::get('/proyectos/{id}/edit', [ProyectoController::class, 'edit']);
    Route::put('/proyectos/{id}', [ProyectoController::class, 'update']);
    Route::delete('/proyectos/{id}', [ProyectoController::class, 'destroy']);
    Route::put('/proyectos/{id}/estado', [ProyectoController::class, 'cambiarEstado']);
    Route::post('/proyectos/{id}/colaboradores', [ProyectoController::class, 'agregarColaborador']);
    Route::delete('/proyectos/{id}/colaboradores/{usuarioId}', [ProyectoController::class, 'eliminarColaborador']);
    Route::get('/proyectos/{id}/historial', [ProyectoController::class, 'historial']);

    // CRUD de tareas, cambio de estado y asignación
    Route::get('/proyectos/{proyectoId}/tareas/create', [TareaController::class, 'create']);
    Route::post('/proyectos/{proyectoId}/tareas', [TareaController::class, 'store']);
    Route::get('/tareas/{id}', [TareaController::class, 'show']);
    Route::get('/tareas/{id}/edit', [TareaController::class, 'edit']);
    Route::put('/tareas/{id}', [TareaController::class, 'update']);
    Route::delete('/tareas/{id}', [TareaController::class, 'destroy']);
    Route::put('/tareas/{id}/estado', [TareaController::class, 'cambiarEstado']);
    Route::put('/tareas/{id}/asignar', [TareaController::class, 'asignar']);

    // Módulo de  Administrador del sistema
    Route::middleware('superusuario')->group(function () {
        Route::get('/admin', [AdministracionController::class, 'panel']);
        Route::put('/admin/usuarios/{id}/restringir', [AdministracionController::class, 'restringirUsuario']);
        Route::put('/admin/usuarios/{id}/reactivar', [AdministracionController::class, 'reactivarUsuario']);
    });
});
