@extends('layouts.app')

@section('titulo', 'Panel de Administración - Super Usuario')

@section('contenido')
<div class="encabezado-pagina">
    <div>
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <h1 style="margin: 0;">Panel de Administración del Sistema</h1>
            <span class="insignia" style="background: #ffd700; color: #222; font-weight: 800;">Super Usuario</span>
            <span class="insignia estado-en_proceso">Solo Consulta &bull; Control de Infracciones</span>
        </div>
        <p class="subtitulo">Visibilidad total de la plataforma. Puedes consultar cualquier proyecto y restringir el acceso a usuarios por infracciones.</p>
    </div>
</div>

<div class="tablero-metricas" style="margin-top: 0; margin-bottom: 24px;">
    <div class="metrica-caja">
        <span class="metrica-etiqueta">Total de usuarios</span>
        <span class="metrica-valor">{{ $totalUsuarios }}</span>
    </div>
    <div class="metrica-caja">
        <span class="metrica-etiqueta">Usuarios restringidos</span>
        <span class="metrica-valor" style="color: {{ $usuariosRestringidos > 0 ? 'var(--rojo)' : 'inherit' }};">
            {{ $usuariosRestringidos }}
        </span>
    </div>
    <div class="metrica-caja">
        <span class="metrica-etiqueta">Proyectos en la plataforma</span>
        <span class="metrica-valor">{{ $totalProyectos }}</span>
    </div>
    <div class="metrica-caja">
        <span class="metrica-etiqueta">Total de tareas registradas</span>
        <span class="metrica-valor">{{ $totalTareas }}</span>
    </div>
    <div class="metrica-caja">
        <span class="metrica-etiqueta">Horas totales estimadas</span>
        <span class="metrica-valor">{{ number_format($totalHorasEstimadas, 2) }} h</span>
    </div>
    <div class="metrica-caja">
        <span class="metrica-etiqueta">Horas totales reales</span>
        <span class="metrica-valor">{{ number_format($totalHorasReales, 2) }} h</span>
    </div>
</div>

<!-- SECCIÓN 1: CONTROL DE USUARIOS Y RESTRICCIÓN POR INFRACCIONES -->
<div class="tarjeta" style="margin-bottom: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; flex-wrap: wrap; gap: 8px;">
        <h2 style="margin: 0; font-size: 1.25rem;">Control de Usuarios y Restricción por Infracciones</h2>
        <span class="texto-suave" style="font-size: 0.88rem;">Restringe o habilita el acceso inmediatamente al detectar una infracción.</span>
    </div>

    <div class="tabla-envoltura">
        <table class="tabla">
            <thead>
                <tr>
                    <th>Usuario</th>
                    <th>Contacto</th>
                    <th>Rol</th>
                    <th>Estado de Acceso</th>
                    <th>Proyectos / Tareas</th>
                    <th>Acción por Infracciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($usuarios as $usr)
                    <tr style="{{ $usr->esta_restringido ? 'background-color: #fff6f6;' : '' }}">
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span class="avatar avatar-pequeno">{{ $usr->iniciales() }}</span>
                                <div>
                                    <strong>{{ $usr->nombreCompleto() }}</strong><br>
                                    <small class="texto-suave">{{ '@' . $usr->nombre_usuario }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <small>{{ $usr->correo }}</small><br>
                            <small class="texto-suave">{{ $usr->telefono }}</small>
                        </td>
                        <td>
                            @if ($usr->esSuperUsuario())
                                <span class="insignia" style="background: #ffd700; color: #222;">Super Admin</span>
                            @else
                                <span class="insignia estado-agendado">Usuario Regular</span>
                            @endif
                        </td>
                        <td>
                            @if ($usr->esta_restringido)
                                <span class="insignia" style="background: var(--rojo); color: #fff;">Acceso Restringido</span>
                                <div style="margin-top: 4px; font-size: 0.8rem; color: var(--rojo);">
                                    <strong>Infracción:</strong> {{ $usr->motivo_restriccion }}
                                </div>
                            @else
                                <span class="insignia estado-finalizado">Acceso Activo</span>
                            @endif
                        </td>
                        <td>
                            <small>
                                {{ $usr->proyectos_encargados_count }} encargado &bull;
                                {{ $usr->proyectos_colaborando_count }} colaborador &bull;
                                {{ $usr->tareas_asignadas_count }} tareas
                            </small>
                        </td>
                        <td>
                            @if ((int) $usr->id === (int) Auth::id())
                                <small class="texto-suave">Tu cuenta actual</small>
                            @elseif ($usr->esSuperUsuario())
                                <small class="texto-suave">Superusuario</small>
                            @elseif ($usr->esta_restringido)
                                <form action="/admin/usuarios/{{ $usr->id }}/reactivar" method="POST" style="margin: 0;">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="btn btn-exito btn-pequeno" onclick="return confirm('¿Restaurar el acceso al usuario {{ $usr->nombreCompleto() }}?');">
                                        Reactivar acceso
                                    </button>
                                </form>
                            @else
                                <button type="button" class="btn btn-peligro btn-pequeno" onclick="abrirModalRestringir({{ $usr->id }}, {{ \Illuminate\Support\Js::from($usr->nombreCompleto()) }})">
                                    Restringir acceso
                                </button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- SECCIÓN 2: CONSULTA GLOBAL DE PROYECTOS -->
<div class="tarjeta" style="margin-bottom: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; flex-wrap: wrap; gap: 8px;">
        <h2 style="margin: 0; font-size: 1.25rem;">Consulta de Todos los Proyectos en la Plataforma</h2>
        <span class="insignia estado-en_revision">Modo solo lectura</span>
    </div>

    <div class="tabla-envoltura">
        <table class="tabla">
            <thead>
                <tr>
                    <th>Proyecto</th>
                    <th>Encargado</th>
                    <th>Estado</th>
                    <th>Colaboradores</th>
                    <th>Tareas</th>
                    <th>Acciones de consulta</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($proyectos as $proy)
                    @php
                        $totT = $proy->tareas->count();
                        $finT = $proy->tareas->where('estado', 'finalizado')->count();
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $proy->nombre }}</strong>
                            <p style="margin: 2px 0 0; font-size: 0.82rem;" class="texto-suave">
                                {{ \Illuminate\Support\Str::limit($proy->descripcion, 75) }}
                            </p>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <span class="avatar avatar-pequeno">{{ $proy->encargado->iniciales() }}</span>
                                <span>{{ $proy->encargado->nombreCompleto() }}</span>
                            </div>
                        </td>
                        <td>
                            <span class="insignia estado-{{ $proy->estado }}">{{ $proy->etiquetaEstado() }}</span>
                        </td>
                        <td>{{ $proy->colaboradores->count() }} persona(s)</td>
                        <td>{{ $finT }}/{{ $totT }} finalizadas</td>
                        <td>
                            <div class="grupo-acciones">
                                <a href="/proyectos/{{ $proy->id }}" class="btn btn-secundario btn-pequeno">Ver Tablero</a>
                                <a href="/proyectos/{{ $proy->id }}/historial" class="btn btn-secundario btn-pequeno">Historial</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center;" class="texto-suave">No hay proyectos registrados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- SECCIÓN 3: CONSULTA GLOBAL DE TODAS LAS TAREAS -->
<div class="tarjeta" style="margin-bottom: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; flex-wrap: wrap; gap: 8px;">
        <h2 style="margin: 0; font-size: 1.25rem;">Consulta Global de Todas las Tareas</h2>
        <span class="insignia estado-en_revision">Modo solo lectura</span>
    </div>

    <div class="tabla-envoltura">
        <table class="tabla">
            <thead>
                <tr>
                    <th>Tarea</th>
                    <th>Proyecto</th>
                    <th>Encargado</th>
                    <th>Estado</th>
                    <th>Horas estimadas</th>
                    <th>Horas reales</th>
                    <th>Contraste</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tareas as $t)
                    @php
                        $dif = $t->diferenciaHoras();
                    @endphp
                    <tr>
                        <td>
                            <a href="/tareas/{{ $t->id }}"><strong>{{ $t->nombre }}</strong></a>
                        </td>
                        <td>
                            @if ($t->proyecto)
                                <a href="/proyectos/{{ $t->proyecto->id }}">{{ $t->proyecto->nombre }}</a>
                            @else
                                <span class="texto-suave">N/A</span>
                            @endif
                        </td>
                        <td>{{ $t->encargado ? $t->encargado->nombreCompleto() : 'Sin asignar' }}</td>
                        <td>
                            <span class="insignia estado-{{ $t->estado }}">{{ $t->etiquetaEstado() }}</span>
                        </td>
                        <td>{{ number_format($t->horas_estimadas, 2) }} h</td>
                        <td>{{ ! is_null($t->horas_reales) ? number_format($t->horas_reales, 2) . ' h' : 'Pendiente' }}</td>
                        <td>
                            @if (is_null($dif))
                                <span class="texto-suave">Pendiente</span>
                            @elseif ($dif < 0)
                                <span class="insignia contraste-ahorro">Ahorro {{ number_format(abs($dif), 2) }} h</span>
                            @elseif ($dif > 0)
                                <span class="insignia contraste-exceso">Exceso +{{ number_format($dif, 2) }} h</span>
                            @else
                                <span class="insignia contraste-exacto">Exacto</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center;" class="texto-suave">No hay tareas registradas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- SECCIÓN 4: ACTIVIDAD RECIENTE GLOBAL (HISTORIAL) -->
<div class="tarjeta">
    <h2 style="margin: 0 0 14px; font-size: 1.25rem;">Actividad Reciente del Sistema (Auditoría Global)</h2>
    @if ($historiales->isEmpty())
        <p class="texto-suave">Sin actividad registrada en la plataforma.</p>
    @else
        <div class="linea-tiempo">
            @foreach ($historiales as $h)
                <article class="evento-historial">
                    <div class="evento-usuario">
                        <span class="avatar avatar-pequeno">{{ $h->usuario ? $h->usuario->iniciales() : '?' }}</span>
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <strong>{{ $h->usuario ? $h->usuario->nombreCompleto() : 'Usuario eliminado' }}</strong>
                                <span class="insignia estado-en_proceso">{{ $h->accion }}</span>
                                <small class="texto-suave">en el proyecto <strong>{{ $h->proyecto ? $h->proyecto->nombre : 'N/A' }}</strong></small>
                            </div>
                            <p style="margin: 4px 0 0; font-size: 0.9rem;">{{ $h->detalle }}</p>
                        </div>
                    </div>
                    <span class="evento-fecha">{{ $h->created_at->format('d/m/Y H:i') }}</span>
                </article>
            @endforeach
        </div>
    @endif
</div>

<!-- MODAL PARA RESTRINGIR ACCESO POR INFRACCIONES -->
<div id="modal-restringir" class="modal-fondo" aria-hidden="true">
    <div class="modal-caja">
        <h3 style="color: var(--rojo);">Restringir acceso a usuario</h3>
        <p class="texto-suave" style="margin-top: 0; font-size: 0.92rem;">
            Usuario a sancionar: <strong id="modal-nombre-usuario"></strong>
        </p>

        <form id="form-restringir-usuario" method="POST">
            @csrf
            @method('PUT')

            <div class="campo-grupo">
                <label for="motivo_infraccion">Motivo de la infracción o sanción</label>
                <textarea
                    id="motivo_infraccion"
                    name="motivo"
                    rows="3"
                    minlength="5"
                    maxlength="255"
                    class="campo-control"
                    placeholder="Ej. Incumplimiento reiterado de entregas, conducta inapropiada con colaboradores..."
                    required
                ></textarea>
                <span class="ayuda-campo">Este motivo se le mostrará al usuario al intentar ingresar a la plataforma.</span>
            </div>

            <div class="grupo-acciones" style="justify-content: flex-end;">
                <button type="button" class="btn btn-secundario" onclick="cerrarModalRestringir()">Cancelar</button>
                <button type="submit" class="btn btn-peligro">Aplicar restricción de acceso</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function abrirModalRestringir(usuarioId, nombreUsuario) {
        const modal = document.getElementById('modal-restringir');
        const form = document.getElementById('form-restringir-usuario');
        document.getElementById('modal-nombre-usuario').textContent = nombreUsuario;
        document.getElementById('motivo_infraccion').value = '';
        form.action = '/admin/usuarios/' + usuarioId + '/restringir';
        modal.classList.add('abierto');
        document.getElementById('motivo_infraccion').focus();
    }

    function cerrarModalRestringir() {
        document.getElementById('modal-restringir').classList.remove('abierto');
    }

    document.getElementById('modal-restringir').addEventListener('click', function(e) {
        if (e.target === this) cerrarModalRestringir();
    });
</script>
@endsection
