<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    public static function reglasValidacion(?int $usuarioId = null): array
    {
        $esActualizacion = ! is_null($usuarioId);

        return [
            'nombre' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\pL\s\-\.\']+$/u'],
            'apellido' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\pL\s\-\.\']+$/u'],
            'correo' => [
                'required',
                'email',
                'max:150',
                $esActualizacion
                    ? Rule::unique('usuarios', 'correo')->ignore($usuarioId)
                    : 'unique:usuarios,correo',
            ],
            'nombre_usuario' => [
                'required',
                'string',
                'min:3',
                'max:60',
                'alpha_dash',
                $esActualizacion
                    ? Rule::unique('usuarios', 'nombre_usuario')->ignore($usuarioId)
                    : 'unique:usuarios,nombre_usuario',
            ],
            'telefono' => ['required', 'string', 'regex:/^(?=(?:.*\d){7,})[0-9+\-\s()]{7,20}$/'],
            'contrasena' => [
                $esActualizacion ? 'nullable' : 'required',
                'string',
                'min:6',
                'max:100',
                'confirmed',
            ],
        ];
    }

    public static function mensajesValidacion(): array
    {
        return [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.min' => 'El nombre debe tener al menos 2 caracteres.',
            'nombre.regex' => 'El nombre solo puede contener letras y espacios.',
            'apellido.required' => 'El apellido es obligatorio.',
            'apellido.min' => 'El apellido debe tener al menos 2 caracteres.',
            'apellido.regex' => 'El apellido solo puede contener letras y espacios.',
            'correo.required' => 'El correo electrónico es obligatorio.',
            'correo.email' => 'Ingresa un correo electrónico válido.',
            'correo.unique' => 'Este correo electrónico ya está registrado.',
            'nombre_usuario.required' => 'El nombre de usuario es obligatorio.',
            'nombre_usuario.min' => 'El nombre de usuario debe tener al menos 3 caracteres.',
            'nombre_usuario.alpha_dash' => 'El nombre de usuario solo puede tener letras, números, guiones y guion bajo.',
            'nombre_usuario.unique' => 'Este nombre de usuario ya está en uso.',
            'telefono.required' => 'El teléfono es obligatorio.',
            'telefono.regex' => 'Ingresa un teléfono válido (7 a 20 caracteres, solo números y signos + - ( )).',
            'contrasena.required' => 'La contraseña es obligatoria.',
            'contrasena.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'contrasena.confirmed' => 'La confirmación de contraseña no coincide.',
        ];
    }

    public function index()
    {
        $consulta = Usuario::withCount(['proyectosEncargados', 'proyectosColaborando']);

        if (Auth::user()->esSuperUsuario()) {
            $usuarios = $consulta->orderByDesc('es_admin')
                ->orderBy('nombre')
                ->get();
        } else {
            $usuarios = $consulta->where('es_admin', false)
                ->orderBy('nombre')
                ->get();
        }

        return view('usuarios.index', compact('usuarios'));
    }

    public function show($id)
    {
        $usuario = Usuario::withCount([
            'proyectosEncargados',
            'proyectosColaborando',
            'tareasAsignadas',
        ])->findOrFail($id);

        if ($usuario->esSuperUsuario() && ! Auth::user()->esSuperUsuario()) {
            abort(403, 'No tienes permiso para ver este perfil.');
        }

        return view('usuarios.show', compact('usuario'));
    }

    public function edit($id)
    {
        if (Auth::user()->esSuperUsuario()) {
            return redirect("/usuarios/{$id}")
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta y no puede modificar usuarios.');
        }

        $usuario = Usuario::findOrFail($id);

        if ($usuario->esSuperUsuario() || (int) $usuario->id !== (int) Auth::id()) {
            abort(403, 'Solo puedes editar tu propia cuenta.');
        }

        return view('usuarios.edit', compact('usuario'));
    }

    public function update(Request $request, $id)
    {
        if (Auth::user()->esSuperUsuario()) {
            return redirect("/usuarios/{$id}")
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta y no puede modificar usuarios.');
        }

        $usuario = Usuario::findOrFail($id);

        if ($usuario->esSuperUsuario() || (int) $usuario->id !== (int) Auth::id()) {
            abort(403, 'Solo puedes modificar tu propia cuenta.');
        }

        $datos = $request->validate(
            self::reglasValidacion($usuario->id),
            self::mensajesValidacion()
        );

        $usuario->nombre = $datos['nombre'];
        $usuario->apellido = $datos['apellido'];
        $usuario->correo = $datos['correo'];
        $usuario->nombre_usuario = $datos['nombre_usuario'];
        $usuario->telefono = $datos['telefono'];

        if (! empty($datos['contrasena'])) {
            $usuario->contrasena = Hash::make($datos['contrasena']);
        }

        $usuario->save();

        return redirect("/usuarios/{$usuario->id}")
            ->with('exito', 'Tu perfil fue actualizado correctamente.');
    }

    public function destroy(Request $request, $id)
    {
        if (Auth::user()->esSuperUsuario()) {
            return redirect('/usuarios')
                ->with('error', 'El administrador del sistema solo tiene permisos de consulta y no puede eliminar usuarios.');
        }

        $usuario = Usuario::findOrFail($id);

        if ($usuario->esSuperUsuario()) {
            abort(403, 'No se puede eliminar la cuenta del administrador del sistema.');
        }

        if ((int) $usuario->id !== (int) Auth::id()) {
            abort(403, 'Solo puedes eliminar tu propia cuenta.');
        }

        if ($usuario->proyectosEncargados()->exists()) {
            return redirect("/usuarios/{$usuario->id}")
                ->with('error', 'No puedes eliminar tu cuenta mientras seas encargado de uno o más proyectos. Elimina tus proyectos primero.');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $usuario->delete();

        return redirect('/login')
            ->with('exito', 'Tu cuenta ha sido eliminada correctamente.');
    }
}
