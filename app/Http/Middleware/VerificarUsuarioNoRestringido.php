<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerificarUsuarioNoRestringido
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->esta_restringido) {
            $motivo = Auth::user()->motivo_restriccion ? " Motivo: " . Auth::user()->motivo_restriccion : "";
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')
                ->withErrors(['acceso' => "Tu acceso ha sido restringido por el administrador debido a infracciones.{$motivo}"]);
        }

        return $next($request);
    }
}
