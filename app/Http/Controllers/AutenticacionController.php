<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AutenticacionController extends Controller
{
    public function mostrarLogin()
    {
        return view('autenticacion.login');
    }

    public function iniciarSesion(Request $request)
    {
        $datos = $request->validate([
            'acceso' => ['required', 'string', 'max:150'],
            'contrasena' => ['required', 'string', 'min:6', 'max:100'],
        ], [
            'acceso.required' => 'Ingresa tu correo electrónico o nombre de usuario.',
            'contrasena.required' => 'Ingresa tu contraseña.',
            'contrasena.min' => 'La contraseña debe tener al menos 6 caracteres.',
        ]);

        $usuario = Usuario::where('correo', $datos['acceso'])
            ->orWhere('nombre_usuario', $datos['acceso'])
            ->first();

        if (! $usuario || ! Hash::check($datos['contrasena'], $usuario->contrasena)) {
            return back()
                ->withErrors(['acceso' => 'El correo/usuario o la contraseña son incorrectos.'])
                ->withInput($request->only('acceso'));
        }

        if ($usuario->esta_restringido) {
            $motivo = $usuario->motivo_restriccion ? " Motivo: {$usuario->motivo_restriccion}." : '';
            return back()
                ->withErrors(['acceso' => "El acceso a esta cuenta ha sido restringido por infracciones al reglamento.{$motivo}"])
                ->withInput($request->only('acceso'));
        }

        Auth::login($usuario);
        $request->session()->regenerate();

        $destino = $usuario->esSuperUsuario() ? '/admin' : '/proyectos';

        return redirect($destino)
            ->with('exito', 'Bienvenido, ' . $usuario->nombre . '.');
    }

    public function mostrarRegistro()
    {
        return view('autenticacion.registro');
    }

    public function registrar(Request $request)
    {
        $datos = $request->validate(
            UsuarioController::reglasValidacion(),
            UsuarioController::mensajesValidacion()
        );

        $usuario = Usuario::create([
            'nombre' => $datos['nombre'],
            'apellido' => $datos['apellido'],
            'correo' => $datos['correo'],
            'nombre_usuario' => $datos['nombre_usuario'],
            'telefono' => $datos['telefono'],
            'contrasena' => Hash::make($datos['contrasena']),
        ]);

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect('/proyectos')
            ->with('exito', 'Cuenta creada correctamente. ¡Bienvenido, ' . $usuario->nombre . '!');
    }

    public function cerrarSesion(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')
            ->with('exito', 'Sesión cerrada correctamente.');
    }
}
