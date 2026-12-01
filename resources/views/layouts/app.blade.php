<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', 'Gestor de Proyectos en Equipo')</title>
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
</head>
<body>
    @auth
        <header class="barra-navegacion">
            <div class="barra-izquierda">
                <a href="/proyectos" class="marca">
                    <span class="marca-icono">GP</span>
                    <span>Gestor de Proyectos</span>
                </a>
                <nav class="nav-enlaces">
                    <a href="/proyectos" class="nav-enlace {{ request()->is('proyectos*') ? 'activo' : '' }}">
                        {{ Auth::user()->esSuperUsuario() ? 'Proyectos' : 'Mis Proyectos' }}
                    </a>
                    <a href="/usuarios" class="nav-enlace {{ request()->is('usuarios*') ? 'activo' : '' }}">
                        Usuarios
                    </a>
                    @if (Auth::user()->esSuperUsuario())
                        <a href="/admin" class="nav-enlace nav-enlace-admin {{ request()->is('admin*') ? 'activo' : '' }}">
                            Panel Administrador
                        </a>
                    @endif
                </nav>
            </div>
            <div class="barra-derecha">
                @if (Auth::user()->esSuperUsuario())
                    <div class="usuario-barra">
                        <span class="avatar">{{ Auth::user()->iniciales() }}</span>
                        <span>{{ Auth::user()->nombreCompleto() }}</span>
                        <span class="insignia insignia-admin">Super Admin</span>
                    </div>
                @else
                    <a href="/usuarios/{{ Auth::id() }}" class="usuario-barra" style="color: #fff; text-decoration: none;" title="Ver mi perfil">
                        <span class="avatar">{{ Auth::user()->iniciales() }}</span>
                        <span>{{ Auth::user()->nombreCompleto() }}</span>
                    </a>
                @endif
                <form action="/logout" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" class="btn btn-blanco-borde btn-pequeno">Cerrar sesión</button>
                </form>
            </div>
        </header>

        <main class="contenedor">
            @if (session('exito'))
                <div class="alerta alerta-exito">{{ session('exito') }}</div>
            @endif

            @if (session('error'))
                <div class="alerta alerta-error">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="alerta alerta-error">
                    <strong>Revisa los datos ingresados:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('contenido')
        </main>
    @else
        <main class="contenedor-auth">
            @yield('contenido')
        </main>
    @endauth

    @yield('scripts')
</body>
</html>
