<?php

namespace App\Http\Controllers;

use App\Models\Historial;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TareaController extends Controller
{
    public function create($proyectoId)
    {
        if (Auth::user()->esSuperUsuario()) {
            return redirect("/proyectos/{$proyectoId}")
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta y no puede crear tareas.');
        }

        $proyecto = Proyecto::with(['encargado', 'colaboradores'])->findOrFail($proyectoId);

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        if (! $proyecto->esEncargado(Auth::id())) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'Solo el encargado del proyecto puede crear tareas.');
        }

        $esEncargado = true;
        $miembros = $proyecto->miembros();

        return view('tareas.create', compact('proyecto', 'esEncargado', 'miembros'));
    }

    public function store(Request $request, $proyectoId)
    {
        if (Auth::user()->esSuperUsuario()) {
            return redirect("/proyectos/{$proyectoId}")
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta y no puede crear tareas.');
        }

        $proyecto = Proyecto::with(['encargado', 'colaboradores'])->findOrFail($proyectoId);

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        if (! $proyecto->esEncargado(Auth::id())) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'Solo el encargado del proyecto puede crear tareas.');
        }

        $reglas = [
            'nombre' => ['required', 'string', 'min:3', 'max:150'],
            'descripcion' => ['required', 'string', 'min:5', 'max:2000'],
            'estado' => ['required', 'in:agendado'],
            'horas_estimadas' => ['required', 'numeric', 'gt:0', 'max:9999.99'],
            'encargado_id' => ['nullable', 'integer', 'exists:usuarios,id'],
        ];

        $datos = $request->validate($reglas, [
            'nombre.required' => 'El nombre de la tarea es obligatorio.',
            'nombre.min' => 'El nombre de la tarea debe tener al menos 3 caracteres.',
            'descripcion.required' => 'La descripción de la tarea es obligatoria.',
            'descripcion.min' => 'La descripción debe tener al menos 5 caracteres.',
            'estado.required' => 'El estado inicial es obligatorio.',
            'estado.in' => 'Una tarea nueva solo puede iniciar en estado Agendado.',
            'horas_estimadas.required' => 'Las horas estimadas son obligatorias.',
            'horas_estimadas.numeric' => 'Las horas estimadas deben ser un número válido.',
            'horas_estimadas.gt' => 'Las horas estimadas deben ser mayores a 0.',
            'encargado_id.exists' => 'El usuario seleccionado no existe.',
        ]);

        $encargadoTareaId = ! empty($datos['encargado_id']) ? (int) $datos['encargado_id'] : null;

        if (! is_null($encargadoTareaId)) {
            if (! $proyecto->esMiembro($encargadoTareaId)) {
                return back()->withInput()->withErrors([
                    'encargado_id' => 'Solo puedes asignar tareas a miembros del proyecto.',
                ]);
            }

            $usuarioAsignado = Usuario::find($encargadoTareaId);
            if ($usuarioAsignado && $usuarioAsignado->esta_restringido) {
                return back()->withInput()->withErrors([
                    'encargado_id' => 'No se puede asignar una tarea a un usuario cuyo acceso está restringido.',
                ]);
            }
        }

        $tarea = Tarea::create([
            'proyecto_id' => $proyecto->id,
            'encargado_id' => $encargadoTareaId,
            'nombre' => $datos['nombre'],
            'descripcion' => $datos['descripcion'],
            'estado' => 'agendado',
            'horas_estimadas' => $datos['horas_estimadas'],
            'horas_reales' => null,
        ]);

        if ($proyecto->estado === 'finalizado') {
            $proyecto->estado = 'en_proceso';
            $proyecto->save();

            Historial::registrar(
                $proyecto->id,
                Auth::id(),
                'Estado de proyecto cambiado',
                "El proyecto volvió a 'En proceso' al agregarse la tarea '{$tarea->nombre}'."
            );
        }

        $detalleAsignacion = $tarea->encargado
            ? " Asignada a {$tarea->encargado->nombreCompleto()}."
            : ' Sin usuario asignado.';

        Historial::registrar(
            $proyecto->id,
            Auth::id(),
            'Tarea creada',
            "Creó la tarea '{$tarea->nombre}' ({$tarea->horas_estimadas} h estimadas) en estado '{$tarea->etiquetaEstado()}'.{$detalleAsignacion}"
        );

        return redirect("/proyectos/{$proyecto->id}")
            ->with('exito', 'Tarea creada correctamente.');
    }

    public function show($id)
    {
        $tarea = Tarea::with(['proyecto.encargado', 'proyecto.colaboradores', 'encargado'])
            ->findOrFail($id);

        $proyecto = $tarea->proyecto;

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        $esEncargado = $proyecto->esEncargado(Auth::id());
        $miembros = $proyecto->miembros();

        return view('tareas.show', compact('tarea', 'proyecto', 'esEncargado', 'miembros'));
    }

    public function edit($id)
    {
        $tarea = Tarea::with(['proyecto.encargado', 'proyecto.colaboradores', 'encargado'])
            ->findOrFail($id);

        $proyecto = $tarea->proyecto;

        if (Auth::user()->esSuperUsuario()) {
            return redirect("/tareas/{$tarea->id}")
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta.');
        }

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        if (! $proyecto->esEncargado(Auth::id())) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'Solo el encargado del proyecto puede editar las tareas.');
        }

        $esEncargado = true;
        $miembros = $proyecto->miembros();

        return view('tareas.edit', compact('tarea', 'proyecto', 'esEncargado', 'miembros'));
    }

    public function update(Request $request, $id)
    {
        $tarea = Tarea::with(['proyecto.encargado', 'proyecto.colaboradores'])
            ->findOrFail($id);

        $proyecto = $tarea->proyecto;

        if (Auth::user()->esSuperUsuario()) {
            return redirect("/tareas/{$tarea->id}")
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta.');
        }

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        if (! $proyecto->esEncargado(Auth::id())) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'Solo el encargado del proyecto puede editar las tareas.');
        }

        $reglas = [
            'nombre' => ['required', 'string', 'min:3', 'max:150'],
            'descripcion' => ['required', 'string', 'min:5', 'max:2000'],
            'estado' => ['required', 'in:agendado,en_proceso,en_revision,finalizado'],
            'horas_estimadas' => ['required', 'numeric', 'gt:0', 'max:9999.99'],
            'horas_reales' => ['nullable', 'numeric', 'gt:0', 'max:9999.99'],
            'encargado_id' => ['nullable', 'integer', 'exists:usuarios,id'],
        ];

        $necesitaHorasReales = false;
        if ($request->input('estado') === 'en_revision') {
            $necesitaHorasReales = ! ($tarea->estado === 'finalizado' && ! is_null($tarea->horas_reales) && ! $request->has('horas_reales'));
        } elseif ($request->input('estado') === 'finalizado') {
            $necesitaHorasReales = is_null($tarea->horas_reales) || $request->has('horas_reales');
        }

        if ($necesitaHorasReales) {
            $reglas['horas_reales'] = ['required', 'numeric', 'gt:0', 'max:9999.99'];
        }

        $datos = $request->validate($reglas, [
            'nombre.required' => 'El nombre de la tarea es obligatorio.',
            'nombre.min' => 'El nombre de la tarea debe tener al menos 3 caracteres.',
            'descripcion.required' => 'La descripción de la tarea es obligatoria.',
            'descripcion.min' => 'La descripción debe tener al menos 5 caracteres.',
            'estado.required' => 'El estado es obligatorio.',
            'estado.in' => 'El estado seleccionado no es válido.',
            'horas_estimadas.required' => 'Las horas estimadas son obligatorias.',
            'horas_estimadas.numeric' => 'Las horas estimadas deben ser un número válido.',
            'horas_estimadas.gt' => 'Las horas estimadas deben ser mayores a 0.',
            'horas_reales.required' => 'Debes ingresar las horas reales invertidas para enviar a revisión o finalizar la tarea.',
            'horas_reales.numeric' => 'Las horas reales deben ser un número válido.',
            'horas_reales.gt' => 'Las horas reales invertidas deben ser mayores a 0.',
            'encargado_id.exists' => 'El usuario seleccionado no existe.',
        ]);

        $nuevoEncargadoId = ! empty($datos['encargado_id']) ? (int) $datos['encargado_id'] : null;

        if (! is_null($nuevoEncargadoId) && ! $proyecto->esMiembro($nuevoEncargadoId)) {
            return back()->withInput()->withErrors([
                'encargado_id' => 'Solo puedes asignar tareas a miembros del proyecto.',
            ]);
        }

        if (! is_null($nuevoEncargadoId) && $nuevoEncargadoId !== (int) $tarea->encargado_id) {
            $usuarioNuevo = Usuario::find($nuevoEncargadoId);
            if ($usuarioNuevo && $usuarioNuevo->esta_restringido) {
                return back()->withInput()->withErrors([
                    'encargado_id' => 'No se puede asignar una tarea a un usuario cuyo acceso está restringido.',
                ]);
            }
        }

        $estadoAnterior = $tarea->estado;
        $etiquetaAnterior = $tarea->etiquetaEstado();

        $tarea->nombre = $datos['nombre'];
        $tarea->descripcion = $datos['descripcion'];
        $tarea->estado = $datos['estado'];
        $tarea->horas_estimadas = $datos['horas_estimadas'];
        $tarea->horas_reales = in_array($datos['estado'], ['en_revision', 'finalizado'], true)
            ? ($request->filled('horas_reales') ? $datos['horas_reales'] : $tarea->horas_reales)
            : null;
        $tarea->encargado_id = $nuevoEncargadoId;
        $tarea->save();

        if ($estadoAnterior === 'finalizado' && $tarea->estado !== 'finalizado' && $proyecto->estado === 'finalizado') {
            $proyecto->estado = 'en_proceso';
            $proyecto->save();

            Historial::registrar(
                $proyecto->id,
                Auth::id(),
                'Estado de proyecto cambiado',
                "El proyecto volvió a 'En proceso' al reabrirse la tarea '{$tarea->nombre}'."
            );
        }

        if ($estadoAnterior !== 'finalizado' && $tarea->estado === 'finalizado') {
            Historial::registrar(
                $proyecto->id,
                Auth::id(),
                'Tarea finalizada',
                "Finalizó la tarea '{$tarea->nombre}' (Estimado: {$tarea->horas_estimadas} h | Real invertido: {$tarea->horas_reales} h)."
            );
        } elseif ($estadoAnterior !== 'en_revision' && $tarea->estado === 'en_revision') {
            Historial::registrar(
                $proyecto->id,
                Auth::id(),
                'Tarea enviada a revisión',
                "Envió la tarea '{$tarea->nombre}' a 'En revisión' reportando {$tarea->horas_reales} h reales invertidas (estimadas: {$tarea->horas_estimadas} h)."
            );
        } else {
            $detalle = "Actualizó la tarea '{$tarea->nombre}'.";
            if ($etiquetaAnterior !== $tarea->etiquetaEstado()) {
                $detalle .= " Estado: '{$etiquetaAnterior}' -> '{$tarea->etiquetaEstado()}'.";
            }

            Historial::registrar($proyecto->id, Auth::id(), 'Tarea actualizada', $detalle);
        }

        return redirect("/proyectos/{$proyecto->id}")
            ->with('exito', 'Tarea actualizada correctamente.');
    }

    public function cambiarEstado(Request $request, $id)
    {
        $tarea = Tarea::with('proyecto')->findOrFail($id);
        $proyecto = $tarea->proyecto;

        if (Auth::user()->esSuperUsuario()) {
            return back()->with('error', 'El administrador del sistema solo tiene permisos de consulta.');
        }

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        $esEncargado = $proyecto->esEncargado(Auth::id());

        $datosEstado = $request->validate([
            'estado' => ['required', 'in:agendado,en_proceso,en_revision,finalizado'],
        ], [
            'estado.required' => 'El estado es obligatorio.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ]);

        if ($datosEstado['estado'] === 'finalizado' && ! $esEncargado) {
            return back()->with('error', 'Solo el encargado del proyecto puede finalizar una tarea.');
        }

        if ($tarea->estado === 'finalizado' && ! $esEncargado) {
            return back()->with('error', 'Solo el encargado del proyecto puede reabrir una tarea finalizada.');
        }

        if (! $esEncargado) {
            if (is_null($tarea->encargado_id)) {
                return back()->with('error', 'Primero debes asignarte la tarea para poder cambiar su estado.');
            }

            if ((int) $tarea->encargado_id !== (int) Auth::id()) {
                return back()->with('error', 'Solo el encargado de la tarea o el encargado del proyecto puede cambiar su estado.');
            }
        }

        $horasReales = null;
        if ($datosEstado['estado'] === 'en_revision') {
            if ($tarea->estado === 'finalizado' && ! is_null($tarea->horas_reales) && ! $request->filled('horas_reales')) {
                $horasReales = $tarea->horas_reales;
            } else {
                $datosHoras = $request->validate([
                    'horas_reales' => ['required', 'numeric', 'gt:0', 'max:9999.99'],
                ], [
                    'horas_reales.required' => 'Debes ingresar las horas reales invertidas para enviar la tarea a revisión.',
                    'horas_reales.numeric' => 'Las horas reales deben ser un número válido.',
                    'horas_reales.gt' => 'Las horas reales invertidas deben ser mayores a 0.',
                ]);
                $horasReales = $datosHoras['horas_reales'];
            }
        } elseif ($datosEstado['estado'] === 'finalizado') {
            if ($request->filled('horas_reales')) {
                $datosHoras = $request->validate([
                    'horas_reales' => ['required', 'numeric', 'gt:0', 'max:9999.99'],
                ], [
                    'horas_reales.required' => 'Debes ingresar las horas reales invertidas para finalizar la tarea.',
                    'horas_reales.numeric' => 'Las horas reales deben ser un número válido.',
                    'horas_reales.gt' => 'Las horas reales invertidas deben ser mayores a 0.',
                ]);
                $horasReales = $datosHoras['horas_reales'];
            } elseif (! is_null($tarea->horas_reales) && ! $request->has('horas_reales')) {
                $horasReales = $tarea->horas_reales;
            } else {
                $datosHoras = $request->validate([
                    'horas_reales' => ['required', 'numeric', 'gt:0', 'max:9999.99'],
                ], [
                    'horas_reales.required' => 'Debes ingresar las horas reales invertidas para finalizar la tarea.',
                    'horas_reales.numeric' => 'Las horas reales deben ser un número válido.',
                    'horas_reales.gt' => 'Las horas reales invertidas deben ser mayores a 0.',
                ]);
                $horasReales = $datosHoras['horas_reales'];
            }
        }

        $estadoAnterior = $tarea->estado;
        $etiquetaAnterior = $tarea->etiquetaEstado();

        $tarea->estado = $datosEstado['estado'];
        $tarea->horas_reales = $horasReales;
        $tarea->save();

        if ($estadoAnterior === 'finalizado' && $tarea->estado !== 'finalizado' && $proyecto->estado === 'finalizado') {
            $proyecto->estado = 'en_proceso';
            $proyecto->save();

            Historial::registrar(
                $proyecto->id,
                Auth::id(),
                'Estado de proyecto cambiado',
                "El proyecto volvió a 'En proceso' al reabrirse la tarea '{$tarea->nombre}'."
            );
        }

        if ($tarea->estado === 'finalizado') {
            Historial::registrar(
                $proyecto->id,
                Auth::id(),
                'Tarea finalizada',
                "Finalizó la tarea '{$tarea->nombre}' (Estimado: {$tarea->horas_estimadas} h | Real invertido: {$tarea->horas_reales} h)."
            );
        } elseif ($tarea->estado === 'en_revision' && $estadoAnterior !== 'finalizado') {
            Historial::registrar(
                $proyecto->id,
                Auth::id(),
                'Tarea enviada a revisión',
                "Envió la tarea '{$tarea->nombre}' a 'En revisión' reportando {$tarea->horas_reales} h reales invertidas (estimadas: {$tarea->horas_estimadas} h)."
            );
        } elseif ($estadoAnterior !== $tarea->estado) {
            Historial::registrar(
                $proyecto->id,
                Auth::id(),
                'Estado de tarea cambiado',
                "Movió la tarea '{$tarea->nombre}' de '{$etiquetaAnterior}' a '{$tarea->etiquetaEstado()}'."
            );
        }

        return back()->with('exito', "La tarea '{$tarea->nombre}' pasó a {$tarea->etiquetaEstado()}.");
    }

    public function asignar(Request $request, $id)
    {
        $tarea = Tarea::with(['proyecto.encargado', 'proyecto.colaboradores'])->findOrFail($id);
        $proyecto = $tarea->proyecto;

        if (Auth::user()->esSuperUsuario()) {
            return back()->with('error', 'El administrador del sistema solo tiene permisos de consulta.');
        }

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        $esEncargado = $proyecto->esEncargado(Auth::id());

        if ($esEncargado) {
            $datos = $request->validate([
                'encargado_id' => ['nullable', 'integer', 'exists:usuarios,id'],
            ], [
                'encargado_id.exists' => 'El usuario seleccionado no existe.',
            ]);

            $nuevoEncargadoId = ! empty($datos['encargado_id']) ? (int) $datos['encargado_id'] : null;

            if (! is_null($nuevoEncargadoId) && ! $proyecto->esMiembro($nuevoEncargadoId)) {
                return back()->with('error', 'Solo puedes asignar tareas a miembros del proyecto.');
            }

            if (! is_null($nuevoEncargadoId)) {
                $usuarioAsignado = Usuario::find($nuevoEncargadoId);
                if ($usuarioAsignado && $usuarioAsignado->esta_restringido) {
                    return back()->with('error', 'No se puede asignar una tarea a un usuario cuyo acceso está restringido.');
                }
            }

            $tarea->encargado_id = $nuevoEncargadoId;
            $tarea->save();

            if ($nuevoEncargadoId) {
                Historial::registrar(
                    $proyecto->id,
                    Auth::id(),
                    'Tarea asignada',
                    "Asignó la tarea '{$tarea->nombre}' a {$usuarioAsignado->nombreCompleto()}."
                );
            } else {
                Historial::registrar(
                    $proyecto->id,
                    Auth::id(),
                    'Tarea asignada',
                    "Dejó sin usuario asignado la tarea '{$tarea->nombre}'."
                );
            }
        } else {
            if ($tarea->estado === 'finalizado') {
                return back()->with('error', 'No puedes reasignar una tarea que ya está finalizada.');
            }

            if ($request->filled('encargado_id') && (int) $request->input('encargado_id') !== (int) Auth::id()) {
                return back()->with('error', 'Como colaborador, solo puedes asignarte la tarea a ti mismo.');
            }

            if (! is_null($tarea->encargado_id)) {
                $mensaje = (int) $tarea->encargado_id === (int) Auth::id()
                    ? 'Esta tarea ya está asignada a ti.'
                    : 'Esta tarea ya está asignada a otro integrante. Solo puedes autoasignarte tareas sin asignar.';

                return back()->with('error', $mensaje);
            }

            $usuarioActual = Auth::user();
            $tarea->encargado_id = $usuarioActual->id;
            $tarea->save();

            Historial::registrar(
                $proyecto->id,
                $usuarioActual->id,
                'Autoasignación de tarea',
                "Se asignó a sí mismo la tarea '{$tarea->nombre}'."
            );
        }

        return back()->with('exito', 'Asignación de tarea actualizada.');
    }

    public function destroy($id)
    {
        $tarea = Tarea::with('proyecto')->findOrFail($id);
        $proyecto = $tarea->proyecto;

        if (Auth::user()->esSuperUsuario()) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta.');
        }

        if (! $proyecto->tieneAcceso(Auth::id())) {
            abort(403, 'No tienes permiso para acceder a este proyecto.');
        }

        if (! $proyecto->esEncargado(Auth::id())) {
            return redirect("/proyectos/{$proyecto->id}")
                ->with('error', 'Solo el encargado del proyecto puede eliminar tareas.');
        }

        $nombreTarea = $tarea->nombre;
        $tarea->delete();

        Historial::registrar(
            $proyecto->id,
            Auth::id(),
            'Tarea eliminada',
            "Eliminó la tarea '{$nombreTarea}' del proyecto."
        );

        if ($proyecto->estado === 'finalizado' && $proyecto->tareas()->count() === 0) {
            $proyecto->estado = 'agendado';
            $proyecto->save();

            Historial::registrar(
                $proyecto->id,
                Auth::id(),
                'Estado de proyecto cambiado',
                "El proyecto volvió a 'Agendado' porque ya no tiene tareas registradas."
            );
        }

        return redirect("/proyectos/{$proyecto->id}")
            ->with('exito', 'Tarea eliminada correctamente.');
    }
}
