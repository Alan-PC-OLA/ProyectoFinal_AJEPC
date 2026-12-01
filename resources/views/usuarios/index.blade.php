@extends('layouts.app')

@section('titulo', 'Usuarios - Gestor de Proyectos')

@section('contenido')
<div class="encabezado-pagina">
    <div>
        <h1>Usuarios del sistema</h1>
        @if (Auth::user()->esSuperUsuario())
            <p class="subtitulo">Vista de solo consulta de todas las cuentas registradas.</p>
        @else
            <p class="subtitulo">Directorio de integrantes registrados. Solo puedes editar o eliminar tu propia cuenta.</p>
        @endif
    </div>
    @if (Auth::user()->esSuperUsuario())
        <a href="/admin" class="btn btn-primario">Ir al Panel Administrador</a>
    @else
        <a href="/usuarios/{{ Auth::id() }}" class="btn btn-primario">Mi perfil</a>
    @endif
</div>

<div class="tabla-envoltura">
    <table class="tabla">
        <thead>
            <tr>
                <th>Nombre completo</th>
                <th>Usuario</th>
                <th>Correo electrónico</th>
                <th>Teléfono</th>
                <th>Proyectos</th>
                @if (Auth::user()->esSuperUsuario())
                    <th>Estado</th>
                @endif
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($usuarios as $usuario)
                <tr>
                    <td>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span class="avatar avatar-pequeno">{{ $usuario->iniciales() }}</span>
                            <strong>{{ $usuario->nombreCompleto() }}</strong>
                            @if ($usuario->esSuperUsuario())
                                <span class="insignia" style="background: #ffd700; color: #222;">Super Admin</span>
                            @endif
                        </div>
                    </td>
                    <td>{{ '@' . $usuario->nombre_usuario }}</td>
                    <td>{{ $usuario->correo }}</td>
                    <td>{{ $usuario->telefono }}</td>
                    <td>
                        <span class="insignia rol-encargado">{{ $usuario->proyectos_encargados_count }} encargado</span>
                        <span class="insignia rol-colaborador">{{ $usuario->proyectos_colaborando_count }} colaborador</span>
                    </td>
                    @if (Auth::user()->esSuperUsuario())
                        <td>
                            @if ($usuario->esta_restringido)
                                <span class="insignia" style="background: var(--rojo); color: #fff;">Restringido</span>
                            @else
                                <span class="insignia estado-finalizado">Activo</span>
                            @endif
                        </td>
                    @endif
                    <td>
                        <div class="grupo-acciones">
                            <a href="/usuarios/{{ $usuario->id }}" class="btn btn-secundario btn-pequeno">Ver</a>
                            @if (! Auth::user()->esSuperUsuario() && (int) $usuario->id === (int) Auth::id())
                                <a href="/usuarios/{{ $usuario->id }}/edit" class="btn btn-secundario btn-pequeno">Editar</a>
                                <form action="/usuarios/{{ $usuario->id }}" method="POST" style="margin: 0;" onsubmit="return confirm('¿Seguro que deseas eliminar tu cuenta? Esta acción cerrará tu sesión.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-peligro btn-pequeno">Eliminar mi cuenta</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ Auth::user()->esSuperUsuario() ? 7 : 6 }}" style="text-align: center;" class="texto-suave">No hay usuarios registrados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
