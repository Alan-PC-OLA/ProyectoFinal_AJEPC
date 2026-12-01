<?php

namespace App\Http\Controllers;

use App\Models\Historial;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProyectoController extends Controller
{
    public function index()
    {
        $usuarioId = Auth::id();
        $esAdmin = Auth::user()->esSuperUsuario();

        $proyectos = Proyecto::with(['encargado', 'colaboradores', 'tareas'])
            ->when(! $esAdmin, function ($consulta) use ($usuarioId) {
                $consulta->where(function ($q) use ($usuarioId) {
                    $q->where('encargado_id', $usuarioId)
                        ->orWhereHas('colaboradores', function ($subconsulta) use ($usuarioId) {
                            $subconsulta->where('usuarios.id', $usuarioId);
                        });
                });
            })
            ->orderByDesc('created_at')
            ->get();

        return view('proyectos.index', compact('proyectos'));
    }

    public function create()
    {
        if (Auth::user()->esSuperUsuario()) {
            return redirect('/proyectos')
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta y no puede crear proyectos.');
        }

        $usuarios = Usuario::where('id', '!=', Auth::id())
            ->where('es_admin', false)
            ->where('esta_restringido', false)
            ->orderBy('nombre')
            ->get();

        return view('proyectos.create', compact('usuarios'));
    }

    public function store(Request $request)
    {
        if (Auth::user()->esSuperUsuario()) {
            return redirect('/proyectos')
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta y no puede crear proyectos.');
        }
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'min:3', 'max:150'],
            'descripcion' => ['required', 'string', 'min:5', 'max:2000'],
            'estado' => ['required', 'in:agendado,en_proceso'],
            'colaboradores' => ['nullable', 'array'],
            'colaboradores.*' => ['integer', 'exists:usuarios,id'],
        ], [
            'nombre.required' => 'El nombre del proyecto es obligatorio.',
            'nombre.min' => 'El nombre del proyecto debe tener al menos 3 caracteres.',
            'descripcion.required' => 'La descripción del proyecto es obligatoria.',
            'descripcion.min' => 'La descripción debe tener al menos 5 caracteres.',
            'estado.required' => 'El estado inicial es obligatorio.',
            'estado.in' => 'Un proyecto nuevo solo puede iniciar como Agendado o En proceso.',
            'colaboradores.*.exists' => 'Uno de los colaboradores seleccionados no existe.',
        ]);

        $proyecto = Proyecto::create([
            'nombre' => $datos['nombre'],
            'descripcion' => $datos['descripcion'],
            'estado' => $datos['estado'],
            'encargado_id' => Auth::id(),
        ]);

        Historial::registrar(
            $proyecto->id,
            Auth::id(),
            'Proyecto creado',
            "Creó el proyecto '{$proyecto->nombre}' con estado '{$proyecto->etiquetaEstado()}'."
        );

        if (! empty($datos['colaboradores'])) {
            $idsColaboradores = collect($datos['colaboradores'])
                ->map(fn ($id) => (int) $id)
                ->reject(fn ($id) => $id === (int) Auth::id())
                ->unique()
                ->values();

            if ($idsColaboradores->isNotEmpty()) {
                $colaboradoresAgregados = Usuario::whereIn('id', $idsColaboradores)
                    ->where('es_admin', false)
                    ->where('esta_restringido', false)
                    ->get();

                if ($colaboradoresAgregados->isNotEmpty()) {
                    $proyecto->colaboradores()->attach($colaboradoresAgregados->pluck('id')->all());

                    foreach ($colaboradoresAgregados as $colaborador) {
                        Historial::registrar(
                            $proyecto->id,
                            Auth::id(),
                            'Colaborador agregado',
                            "Agregó a {$colaborador->nombreCompleto()} (@{$colaborador->nombre_usuario}) como colaborador del proyecto."
                        );
                    }
                }
            }
        }

        return redirect("/proyectos/{$proyecto->id}")
            ->with('exito', 'Proyecto creado correctamente.');
    }

    public function show($id)
    {
        $proyecto = Proyecto::with(['encargado', 'colaboradores', 'tareas.encargado'])
            ->findOrFail($id);

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        $tareasPorEstado = [
            'agendado' => $proyecto->tareas->where('estado', 'agendado')->values(),
            'en_proceso' => $proyecto->tareas->where('estado', 'en_proceso')->values(),
            'en_revision' => $proyecto->tareas->where('estado', 'en_revision')->values(),
            'finalizado' => $proyecto->tareas->where('estado', 'finalizado')->values(),
        ];

        $idsMiembros = $proyecto->colaboradores->pluck('id')
            ->push($proyecto->encargado_id)
            ->unique();

        $usuariosDisponibles = Usuario::whereNotIn('id', $idsMiembros)
            ->where('es_admin', false)
            ->where('esta_restringido', false)
            ->orderBy('nombre')
            ->get();

        $totalTareas = $proyecto->tareas->count();
        $tareasFinalizadas = $tareasPorEstado['finalizado']->count();
        $porcentajeAvance = $totalTareas > 0 ? (int) round(($tareasFinalizadas / $totalTareas) * 100) : 0;
        $totalHorasEstimadas = round((float) $proyecto->tareas->sum('horas_estimadas'), 2);
        $totalHorasReales = round((float) $proyecto->tareas->where('estado', 'finalizado')->sum('horas_reales'), 2);
        $esEncargado = $proyecto->esEncargado(Auth::id());
        $puedeFinalizarse = $proyecto->puedeFinalizarse();

        return view('proyectos.show', compact(
            'proyecto',
            'tareasPorEstado',
            'usuariosDisponibles',
            'totalTareas',
            'tareasFinalizadas',
            'porcentajeAvance',
            'totalHorasEstimadas',
            'totalHorasReales',
            'esEncargado',
            'puedeFinalizarse'
        ));
    }

    public function edit($id)
    {
        if (Auth::user()->esSuperUsuario()) {
            return redirect("/proyectos/{$id}")
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta y no puede editar proyectos.');
        }

        $proyecto = Proyecto::findOrFail($id);

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        if (! $proyecto->esEncargado(Auth::id())) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'Solo el encargado del proyecto puede editar su información.');
        }

        return view('proyectos.edit', compact('proyecto'));
    }

    public function update(Request $request, $id)
    {
        if (Auth::user()->esSuperUsuario()) {
            return redirect("/proyectos/{$id}")
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta y no puede modificar proyectos.');
        }

        $proyecto = Proyecto::findOrFail($id);

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        if (! $proyecto->esEncargado(Auth::id())) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'Solo el encargado del proyecto puede editarlo.');
        }

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'min:3', 'max:150'],
            'descripcion' => ['required', 'string', 'min:5', 'max:2000'],
            'estado' => ['required', 'in:agendado,en_proceso,finalizado'],
        ], [
            'nombre.required' => 'El nombre del proyecto es obligatorio.',
            'nombre.min' => 'El nombre del proyecto debe tener al menos 3 caracteres.',
            'descripcion.required' => 'La descripción del proyecto es obligatoria.',
            'descripcion.min' => 'La descripción debe tener al menos 5 caracteres.',
            'estado.required' => 'El estado del proyecto es obligatorio.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ]);

        if ($errorFinalizar = $this->validarFinalizacionProyecto($proyecto, $datos['estado'])) {
            return back()->withInput()->with('error', $errorFinalizar);
        }

        $estadoAnterior = $proyecto->etiquetaEstado();
        $proyecto->nombre = $datos['nombre'];
        $proyecto->descripcion = $datos['descripcion'];
        $proyecto->estado = $datos['estado'];
        $proyecto->save();

        $detalle = "Actualizó la información del proyecto '{$proyecto->nombre}'.";
        if ($estadoAnterior !== $proyecto->etiquetaEstado()) {
            $detalle .= " Estado: '{$estadoAnterior}' -> '{$proyecto->etiquetaEstado()}'.";
        }

        Historial::registrar($proyecto->id, Auth::id(), 'Proyecto actualizado', $detalle);

        return redirect("/proyectos/{$proyecto->id}")
            ->with('exito', 'Proyecto actualizado correctamente.');
    }

    public function cambiarEstado(Request $request, $id)
    {
        if (Auth::user()->esSuperUsuario()) {
            return redirect("/proyectos/{$id}")
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta y no puede cambiar estados de proyectos.');
        }

        $proyecto = Proyecto::findOrFail($id);

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        if (! $proyecto->esEncargado(Auth::id())) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'Solo el encargado del proyecto puede cambiar su estado.');
        }

        $datos = $request->validate([
            'estado' => ['required', 'in:agendado,en_proceso,finalizado'],
        ], [
            'estado.required' => 'Selecciona un estado válido.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ]);

        if ($errorFinalizar = $this->validarFinalizacionProyecto($proyecto, $datos['estado'])) {
            return redirect("/proyectos/{$proyecto->id}")->with('error', $errorFinalizar);
        }

        if ($proyecto->estado !== $datos['estado']) {
            $estadoAnterior = $proyecto->etiquetaEstado();
            $proyecto->estado = $datos['estado'];
            $proyecto->save();

            Historial::registrar(
                $proyecto->id,
                Auth::id(),
                'Estado de proyecto cambiado',
                "Cambió el estado del proyecto de '{$estadoAnterior}' a '{$proyecto->etiquetaEstado()}'."
            );
        }

        return redirect("/proyectos/{$proyecto->id}")
            ->with('exito', 'Estado del proyecto actualizado a ' . $proyecto->etiquetaEstado() . '.');
    }

    public function destroy($id)
    {
        if (Auth::user()->esSuperUsuario()) {
            return redirect('/proyectos')
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta y no puede eliminar proyectos.');
        }

        $proyecto = Proyecto::findOrFail($id);

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        if (! $proyecto->esEncargado(Auth::id())) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'Solo el encargado del proyecto puede eliminarlo.');
        }

        $proyecto->delete();

        return redirect('/proyectos')
            ->with('exito', 'Proyecto eliminado correctamente.');
    }

    public function agregarColaborador(Request $request, $id)
    {
        if (Auth::user()->esSuperUsuario()) {
            return redirect("/proyectos/{$id}")
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta.');
        }

        $proyecto = Proyecto::findOrFail($id);

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        if (! $proyecto->esEncargado(Auth::id())) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'Solo el encargado del proyecto puede agregar colaboradores.');
        }

        $datos = $request->validate([
            'usuario_id' => ['required', 'integer', 'exists:usuarios,id'],
        ], [
            'usuario_id.required' => 'Selecciona un usuario para agregar como colaborador.',
            'usuario_id.exists' => 'El usuario seleccionado no existe.',
        ]);

        $usuario = Usuario::findOrFail($datos['usuario_id']);

        if ($usuario->esSuperUsuario()) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'El administrador del sistema no puede agregarse como colaborador.');
        }

        if ($usuario->esta_restringido) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'No se puede agregar a un usuario cuyo acceso está restringido.');
        }

        if ((int) $usuario->id === (int) $proyecto->encargado_id) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'El encargado del proyecto ya forma parte del equipo.');
        }

        if ($proyecto->colaboradores()->where('usuarios.id', $usuario->id)->exists()) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'Ese usuario ya es colaborador del proyecto.');
        }

        $proyecto->colaboradores()->attach($usuario->id);

        Historial::registrar(
            $proyecto->id,
            Auth::id(),
            'Colaborador agregado',
            "Agregó a {$usuario->nombreCompleto()} (@{$usuario->nombre_usuario}) como colaborador del proyecto."
        );

        return redirect("/proyectos/{$proyecto->id}")
            ->with('exito', "{$usuario->nombreCompleto()} fue agregado como colaborador.");
    }

    public function eliminarColaborador($id, $usuarioId)
    {
        if (Auth::user()->esSuperUsuario()) {
            return redirect("/proyectos/{$id}")
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta.');
        }

        $proyecto = Proyecto::findOrFail($id);

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        if (! $proyecto->esEncargado(Auth::id())) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'Solo el encargado del proyecto puede eliminar colaboradores.');
        }

        $colaborador = $proyecto->colaboradores()->where('usuarios.id', $usuarioId)->first();

        if (! $colaborador) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'El usuario no es colaborador de este proyecto.');
        }

        $proyecto->colaboradores()->detach($colaborador->id);

        Tarea::where('proyecto_id', $proyecto->id)
            ->where('encargado_id', $colaborador->id)
            ->update(['encargado_id' => null]);

        Historial::registrar(
            $proyecto->id,
            Auth::id(),
            'Colaborador eliminado',
            "Eliminó a {$colaborador->nombreCompleto()} (@{$colaborador->nombre_usuario}) de los colaboradores del proyecto."
        );

        return redirect("/proyectos/{$proyecto->id}")
            ->with('exito', "{$colaborador->nombreCompleto()} fue retirado del proyecto.");
    }

    public function historial($id)
    {
        $proyecto = Proyecto::with('encargado')->findOrFail($id);

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        $historiales = $proyecto->historiales()->with('usuario')->get();

        return view('proyectos.historial', compact('proyecto', 'historiales'));
    }

    private function validarFinalizacionProyecto(Proyecto $proyecto, string $nuevoEstado): ?string
    {
        if ($nuevoEstado !== 'finalizado' || $proyecto->puedeFinalizarse()) {
            return null;
        }

        if ($proyecto->tareas()->count() === 0) {
            return 'No se puede finalizar el proyecto porque aún no tiene tareas registradas.';
        }

        return 'No se puede finalizar el proyecto porque aún existen tareas sin finalizar.';
    }
}
