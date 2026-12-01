<?php

namespace App\Http\Controllers;

use App\Models\Historial;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdministracionController extends Controller
{
    public function panel()
    {
        $usuarios = Usuario::withCount(['proyectosEncargados', 'proyectosColaborando', 'tareasAsignadas'])
            ->orderByDesc('es_admin')
            ->orderBy('nombre')
            ->get();

        $proyectos = Proyecto::with(['encargado', 'colaboradores', 'tareas'])
            ->orderByDesc('created_at')
            ->get();

        $tareas = Tarea::with(['proyecto', 'encargado'])
            ->orderByDesc('created_at')
            ->get();

        $historiales = Historial::with(['proyecto', 'usuario'])
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        $totalUsuarios = $usuarios->count();
        $usuariosRestringidos = $usuarios->where('esta_restringido', true)->count();
        $totalProyectos = $proyectos->count();
        $totalTareas = $tareas->count();
        $totalHorasEstimadas = round((float) $tareas->sum('horas_estimadas'), 2);
        $totalHorasReales = round((float) $tareas->whereNotNull('horas_reales')->sum('horas_reales'), 2);

        return view('administracion.panel', compact(
            'usuarios',
            'proyectos',
            'tareas',
            'historiales',
            'totalUsuarios',
            'usuariosRestringidos',
            'totalProyectos',
            'totalTareas',
            'totalHorasEstimadas',
            'totalHorasReales'
        ));
    }

    public function restringirUsuario(Request $request, $id)
    {
        $usuario = Usuario::findOrFail($id);

        if ((int) $usuario->id === (int) Auth::id()) {
            return back()->with('error', 'No puedes restringir tu propia cuenta de administrador.');
        }

        if ($usuario->esSuperUsuario()) {
            return back()->with('error', 'No se puede restringir a otro superusuario del sistema.');
        }

        $datos = $request->validate([
            'motivo' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'motivo.required' => 'Debes especificar el motivo o la infracción cometida.',
            'motivo.min' => 'El motivo debe tener al menos 5 caracteres.',
        ]);

        $usuario->esta_restringido = true;
        $usuario->motivo_restriccion = $datos['motivo'];
        $usuario->save();

        return back()->with('exito', "Acceso restringido para el usuario {$usuario->nombreCompleto()} por infracciones.");
    }

    public function reactivarUsuario($id)
    {
        $usuario = Usuario::findOrFail($id);

        $usuario->esta_restringido = false;
        $usuario->motivo_restriccion = null;
        $usuario->save();

        return back()->with('exito', "Se ha restaurado el acceso al usuario {$usuario->nombreCompleto()}.");
    }
}
