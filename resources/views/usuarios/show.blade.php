@extends('layouts.app')

@section('titulo', $usuario->nombreCompleto() . ' - Usuario')

@section('contenido')
<div class="contenedor-estrecho">
    <div class="encabezado-pagina">
        <div style="display: flex; align-items: center; gap: 14px;">
            <span class="avatar" style="width: 48px; height: 48px; font-size: 1.05rem; background: var(--azul-suave);">{{ $usuario->iniciales() }}</span>
            <div>
                <h1>{{ $usuario->nombreCompleto() }}</h1>
                <p class="subtitulo">{{ '@' . $usuario->nombre_usuario }}</p>
            </div>
        </div>
        <div class="grupo-acciones">
            @if (! Auth::user()->esSuperUsuario() && (int) $usuario->id === (int) Auth::id())
                <a href="/usuarios/{{ $usuario->id }}/edit" class="btn btn-primario">Editar mi perfil</a>
                <form action="/usuarios/{{ $usuario->id }}" method="POST" style="margin: 0;" onsubmit="return confirm('¿Seguro que deseas eliminar tu cuenta? Esta acción no se puede deshacer.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-peligro">Eliminar mi cuenta</button>
                </form>
            @endif
            <a href="/usuarios" class="btn btn-secundario">Volver</a>
        </div>
    </div>

    <div class="tarjeta">
        <div class="campo-fila">
            <div>
                <span class="metrica-etiqueta">Nombre</span>
                <p style="margin: 4px 0 14px;"><strong>{{ $usuario->nombre }}</strong></p>
            </div>
            <div>
                <span class="metrica-etiqueta">Apellido</span>
                <p style="margin: 4px 0 14px;"><strong>{{ $usuario->apellido }}</strong></p>
            </div>
            <div>
                <span class="metrica-etiqueta">Correo electrónico</span>
                <p style="margin: 4px 0 14px;"><strong>{{ $usuario->correo }}</strong></p>
            </div>
            <div>
                <span class="metrica-etiqueta">Teléfono</span>
                <p style="margin: 4px 0 14px;"><strong>{{ $usuario->telefono }}</strong></p>
            </div>
            <div>
                <span class="metrica-etiqueta">Nombre de usuario</span>
                <p style="margin: 4px 0 14px;"><strong>{{ '@' . $usuario->nombre_usuario }}</strong></p>
            </div>
            <div>
                <span class="metrica-etiqueta">Participación</span>
                <p style="margin: 4px 0 14px;">
                    <span class="insignia rol-encargado">{{ $usuario->proyectos_encargados_count }} proyectos como encargado</span>
                    <span class="insignia rol-colaborador">{{ $usuario->proyectos_colaborando_count }} como colaborador</span>
                    <span class="insignia estado-en_proceso">{{ $usuario->tareas_asignadas_count }} tareas asignadas</span>
                </p>
            </div>

            @if (Auth::user()->esSuperUsuario())
                <div>
                    <span class="metrica-etiqueta">Estado de acceso</span>
                    <p style="margin: 4px 0 0;">
                        @if ($usuario->esta_restringido)
                            <span class="insignia" style="background: var(--rojo); color: #fff;">Acceso Restringido</span>
                            <span class="texto-suave" style="display: block; margin-top: 6px; font-size: 0.88rem;">
                                Motivo: {{ $usuario->motivo_restriccion }}
                            </span>
                        @else
                            <span class="insignia estado-finalizado">Activo</span>
                        @endif
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
