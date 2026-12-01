<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SoloSuperUsuario
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() || ! Auth::user()->esSuperUsuario()) {
            abort(403, 'Acceso restringido: Esta sección es exclusiva para el administrador del sistema.');
        }

        return $next($request);
    }
}
