@extends('layouts.app')

@section('titulo', $proyecto->nombre . ' - Tablero')

@section('contenido')
<section class="tablero-cabecera">
    <div class="tablero-cabecera-superior">
        <div style="flex: 1; min-width: 260px;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 6px;">
                <h1 style="margin: 0;">{{ $proyecto->nombre }}</h1>
                <span class="insignia estado-{{ $proyecto->estado }}">{{ $proyecto->etiquetaEstado() }}</span>
                @if (Auth::user()->esSuperUsuario())
                    <span class="insignia" style="background: #ffd700; color: #222; font-weight: 700;">Super Administrador (Modo Consulta)</span>
                @else
                    <span class="insignia {{ $esEncargado ? 'rol-encargado' : 'rol-colaborador' }}">
                        Tu rol: {{ $esEncargado ? 'Encargado' : 'Colaborador' }}
                    </span>
                @endif
            </div>
            <p class="texto-suave" style="margin: 0 0 8px;">{{ $proyecto->descripcion }}</p>
            <span style="font-size: 0.88rem;">
                Encargado del proyecto: <strong>{{ $proyecto->encargado->nombreCompleto() }}</strong> ({{ '@' . $proyecto->encargado->nombre_usuario }})
            </span>
        </div>

        <div class="grupo-acciones">
            @if ($esEncargado && ! Auth::user()->esSuperUsuario())
                <a href="/proyectos/{{ $proyecto->id }}/tareas/create" class="btn btn-primario">+ Nueva tarea</a>
            @endif
            <a href="/proyectos/{{ $proyecto->id }}/historial" class="btn btn-secundario">Historial</a>
            @if (Auth::user()->esSuperUsuario())
                <a href="/admin" class="btn btn-secundario">Volver al Panel Admin</a>
            @elseif ($esEncargado)
                <a href="/proyectos/{{ $proyecto->id }}/edit" class="btn btn-secundario">Editar proyecto</a>
                <form action="/proyectos/{{ $proyecto->id }}" method="POST" style="margin: 0;" onsubmit="return confirm('¿Seguro que deseas eliminar este proyecto y todas sus tareas?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-peligro">Eliminar</button>
                </form>
            @endif
        </div>
    </div>

    @if ($esEncargado && ! Auth::user()->esSuperUsuario())
        @php
            $tareasPendientes = $totalTareas - $tareasFinalizadas;
        @endphp
        <div style="margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--borde); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
            <form action="/proyectos/{{ $proyecto->id }}/estado" method="POST" class="form-inline">
                @csrf
                @method('PUT')
                <label for="estado_proyecto" style="font-weight: 600; font-size: 0.88rem;">Cambiar estado del proyecto:</label>
                <select id="estado_proyecto" name="estado" class="campo-control">
                    @foreach (\App\Models\Proyecto::ESTADOS as $clave => $etiqueta)
                        @php
                            $deshabilitarFinalizado = $clave === 'finalizado' && ! $puedeFinalizarse;
                        @endphp
                        <option value="{{ $clave }}" {{ $proyecto->estado === $clave ? 'selected' : '' }} {{ $deshabilitarFinalizado ? 'disabled' : '' }}>
                            {{ $etiqueta }}{{ $deshabilitarFinalizado ? ' (requiere terminar todas las tareas)' : '' }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-secundario btn-pequeno">Actualizar estado</button>
            </form>

            <div class="grupo-acciones">
                @if ($proyecto->estado === 'finalizado')
                    <span class="insignia estado-finalizado">&#10003; Proyecto finalizado</span>
                @elseif ($puedeFinalizarse)
                    <span style="font-size: 0.84rem; color: var(--verde); font-weight: 600;">
                        ¡Todas las tareas están terminadas!
                    </span>
                    <form action="/proyectos/{{ $proyecto->id }}/estado" method="POST" style="margin: 0;" onsubmit="return confirm('¿Confirmas que deseas finalizar este proyecto?');">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="estado" value="finalizado">
                        <button type="submit" class="btn btn-exito btn-pequeno">&#10003; Finalizar proyecto</button>
                    </form>
                @else
                    <button type="button" class="btn btn-secundario btn-pequeno" disabled style="opacity: 0.6; cursor: not-allowed;">
                        Finalizar proyecto (bloqueado)
                    </button>
                    <span class="texto-suave" style="font-size: 0.84rem;">
                        @if ($totalTareas === 0)
                            Agrega y finaliza al menos una tarea para poder terminar el proyecto.
                        @else
                            Aún hay {{ $tareasPendientes }} tarea(s) pendiente(s); no se puede terminar el proyecto hasta finalizarlas.
                        @endif
                    </span>
                @endif
            </div>
        </div>
    @endif

    @php
        $horasEstimadasFinalizadas = round((float) $proyecto->tareas->where('estado', 'finalizado')->sum('horas_estimadas'), 2);
        $diferenciaProyecto = round($totalHorasReales - $horasEstimadasFinalizadas, 2);
    @endphp
    <div class="tablero-metricas">
        <div class="metrica-caja">
            <span class="metrica-etiqueta">Progreso general</span>
            <span class="metrica-valor">{{ $tareasFinalizadas }} / {{ $totalTareas }} tareas ({{ $porcentajeAvance }}%)</span>
            <div class="progreso-barra" style="margin-top: 6px;">
                <div class="progreso-relleno" style="width: {{ $porcentajeAvance }}%;"></div>
            </div>
        </div>
        <div class="metrica-caja">
            <span class="metrica-etiqueta">Horas estimadas totales</span>
            <span class="metrica-valor">{{ number_format($totalHorasEstimadas, 2) }} h</span>
        </div>
        <div class="metrica-caja">
            <span class="metrica-etiqueta">Horas reales invertidas</span>
            <span class="metrica-valor">{{ number_format($totalHorasReales, 2) }} h</span>
            @if ($tareasFinalizadas > 0)
                <div style="margin-top: 4px; font-size: 0.78rem;">
                    @if ($diferenciaProyecto < 0)
                        <span class="pildora-hora contraste-ahorro">Ahorro: {{ number_format(abs($diferenciaProyecto), 2) }} h</span>
                    @elseif ($diferenciaProyecto > 0)
                        <span class="pildora-hora contraste-exceso">Exceso: +{{ number_format($diferenciaProyecto, 2) }} h</span>
                    @else
                        <span class="pildora-hora contraste-exacto">Exacto a lo estimado</span>
                    @endif
                </div>
            @endif
        </div>
        <div class="metrica-caja">
            <span class="metrica-etiqueta">Integrantes del equipo</span>
            <span class="metrica-valor">{{ 1 + $proyecto->colaboradores->count() }} persona(s)</span>
        </div>
    </div>
</section>

<section class="franja-colaboradores">
    <div class="lista-chips">
        <strong style="font-size: 0.88rem; margin-right: 4px;">Equipo:</strong>
        <span class="chip-miembro chip-encargado">
            <span class="avatar avatar-pequeno">{{ $proyecto->encargado->iniciales() }}</span>
            <span>{{ $proyecto->encargado->nombreCompleto() }} (Encargado)</span>
        </span>

        @forelse ($proyecto->colaboradores as $colaborador)
            <span class="chip-miembro">
                <span class="avatar avatar-pequeno">{{ $colaborador->iniciales() }}</span>
                <span>{{ $colaborador->nombreCompleto() }}</span>
                @if ($colaborador->esta_restringido)
                    <span style="color: var(--rojo); font-size: 0.76rem; font-weight: 700;">(Restringido)</span>
                @endif
                @if ($esEncargado && ! Auth::user()->esSuperUsuario())
                    <form action="/proyectos/{{ $proyecto->id }}/colaboradores/{{ $colaborador->id }}" method="POST" style="margin: 0;" onsubmit="return confirm('¿Retirar a {{ $colaborador->nombreCompleto() }} del proyecto?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="chip-quitar" title="Eliminar colaborador">&times;</button>
                    </form>
                @endif
            </span>
        @empty
            <span class="texto-suave" style="font-size: 0.86rem;">Sin colaboradores agregados aún.</span>
        @endforelse
    </div>

    @if ($esEncargado && ! Auth::user()->esSuperUsuario())
        @if ($usuariosDisponibles->isNotEmpty())
            <form action="/proyectos/{{ $proyecto->id }}/colaboradores" method="POST" class="form-inline">
                @csrf
                <select name="usuario_id" class="campo-control" required>
                    <option value="">Seleccionar usuario...</option>
                    @foreach ($usuariosDisponibles as $disponible)
                        <option value="{{ $disponible->id }}">
                            {{ $disponible->nombreCompleto() }} ({{ '@' . $disponible->nombre_usuario }})
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-primario btn-pequeno">+ Agregar colaborador</button>
            </form>
        @else
            <span class="texto-suave" style="font-size: 0.84rem;">Todos los usuarios registrados ya están en el proyecto.</span>
        @endif
    @endif
</section>

<section class="tablero-kanban">
    @foreach (\App\Models\Tarea::ESTADOS as $claveEstado => $nombreColumna)
        @php
            $tarjetas = $tareasPorEstado[$claveEstado];
        @endphp

        <div class="columna-kanban columna-{{ $claveEstado }}">
            <div class="columna-cabecera">
                <span class="columna-titulo">
                    <span class="insignia estado-{{ $claveEstado }}">{{ $nombreColumna }}</span>
                </span>
                <span class="columna-contador">{{ $tarjetas->count() }}</span>
            </div>

            <div class="lista-tarjetas">
                @forelse ($tarjetas as $tarea)
                    @php
                        $diferencia = $tarea->diferenciaHoras();
                    @endphp

                    <article class="tarjeta-tarea borde-{{ $tarea->estado }}">
                        <a href="/tareas/{{ $tarea->id }}" class="tarea-titulo">{{ $tarea->nombre }}</a>
                        <p class="tarea-descripcion">{{ \Illuminate\Support\Str::limit($tarea->descripcion, 95) }}</p>

                        <div class="tarea-asignado">
                            @if ($tarea->encargado)
                                <span style="display: inline-flex; align-items: center; gap: 6px;">
                                    <span class="avatar avatar-pequeno">{{ $tarea->encargado->iniciales() }}</span>
                                    <span>{{ $tarea->encargado->nombreCompleto() }}</span>
                                </span>
                            @else
                                <span class="texto-suave">Sin asignar</span>
                            @endif

                            @php
                                $esEncargadoDeTarea = (int) $tarea->encargado_id === (int) Auth::id();
                                $puedeAutoasignarse = ! Auth::user()->esSuperUsuario()
                                    && $tarea->estado !== 'finalizado'
                                    && ($esEncargado ? ! $esEncargadoDeTarea : is_null($tarea->encargado_id));
                            @endphp
                            @if ($puedeAutoasignarse)
                                <form action="/tareas/{{ $tarea->id }}/asignar" method="POST" style="margin: 0;">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="encargado_id" value="{{ Auth::id() }}">
                                    <button type="submit" class="btn-mover">Asignarme</button>
                                </form>
                            @endif
                        </div>

                        <div class="tarea-horas">
                            <span class="pildora-hora">Est: {{ number_format($tarea->horas_estimadas, 2) }} h</span>

                            @if (! is_null($tarea->horas_reales))
                                <span class="pildora-hora">Real: {{ number_format($tarea->horas_reales, 2) }} h</span>
                                @if ($diferencia < 0)
                                    <span class="pildora-hora contraste-ahorro">{{ number_format($diferencia, 2) }} h</span>
                                @elseif ($diferencia > 0)
                                    <span class="pildora-hora contraste-exceso">+{{ number_format($diferencia, 2) }} h</span>
                                @else
                                    <span class="pildora-hora contraste-exacto">Exacto</span>
                                @endif
                            @endif
                        </div>

                        <div class="tarea-movimientos">
                            @if (Auth::user()->esSuperUsuario())
                                <span class="texto-suave" style="font-size: 0.78rem;">Solo lectura (Administrador)</span>
                            @elseif ($tarea->estado === 'finalizado' && ! $esEncargado)
                                <span class="texto-suave" style="font-size: 0.78rem;">Finalizada por el encargado</span>
                            @elseif (! $esEncargado && is_null($tarea->encargado_id))
                                <span class="texto-suave" style="font-size: 0.78rem;">Asígnate la tarea para mover su estado</span>
                            @elseif (! $esEncargado && ! $esEncargadoDeTarea)
                                <span class="texto-suave" style="font-size: 0.78rem;">Solo {{ $tarea->encargado->nombre }} o el encargado del proyecto puede moverla</span>
                            @else
                                @php
                                    $nombreEncargadoTarea = $tarea->encargado ? $tarea->encargado->nombreCompleto() : 'Sin asignar';
                                @endphp
                                @foreach (\App\Models\Tarea::ESTADOS as $estadoDestino => $etiquetaDestino)
                                    @if ($estadoDestino !== $tarea->estado)
                                        @if ($estadoDestino === 'finalizado')
                                            @if ($esEncargado)
                                                <button
                                                    type="button"
                                                    class="btn-mover btn-finalizar-tarea"
                                                    onclick="abrirModalHoras({{ $tarea->id }}, {{ \Illuminate\Support\Js::from($tarea->nombre) }}, '{{ number_format($tarea->horas_estimadas, 2) }}', '{{ $tarea->horas_reales ?? '' }}', 'finalizado', {{ \Illuminate\Support\Js::from($nombreEncargadoTarea) }})"
                                                >
                                                    &#10003; Finalizar
                                                </button>
                                            @endif
                                        @elseif ($estadoDestino === 'en_revision')
                                            @if ($tarea->estado === 'finalizado')
                                                <form action="/tareas/{{ $tarea->id }}/estado" method="POST" style="margin: 0;">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="estado" value="en_revision">
                                                    <button type="submit" class="btn-mover">{{ $etiquetaDestino }}</button>
                                                </form>
                                            @else
                                                <button
                                                    type="button"
                                                    class="btn-mover"
                                                    onclick="abrirModalHoras({{ $tarea->id }}, {{ \Illuminate\Support\Js::from($tarea->nombre) }}, '{{ number_format($tarea->horas_estimadas, 2) }}', '{{ $tarea->horas_reales ?? '' }}', 'en_revision', {{ \Illuminate\Support\Js::from($nombreEncargadoTarea) }})"
                                                >
                                                    {{ $etiquetaDestino }}
                                                </button>
                                            @endif
                                        @else
                                            <form action="/tareas/{{ $tarea->id }}/estado" method="POST" style="margin: 0;">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="estado" value="{{ $estadoDestino }}">
                                                <button type="submit" class="btn-mover">{{ $etiquetaDestino }}</button>
                                            </form>
                                        @endif
                                    @endif
                                @endforeach
                            @endif
                        </div>

                        <div class="tarea-pie">
                            <div class="grupo-acciones">
                                <a href="/tareas/{{ $tarea->id }}">Detalle</a>
                                @if ($esEncargado && ! Auth::user()->esSuperUsuario())
                                    <a href="/tareas/{{ $tarea->id }}/edit">Editar</a>
                                @endif
                            </div>

                            @if ($esEncargado && ! Auth::user()->esSuperUsuario())
                                <form action="/tareas/{{ $tarea->id }}" method="POST" style="margin: 0;" onsubmit="return confirm('¿Eliminar la tarea {{ $tarea->nombre }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" style="background: none; border: none; color: var(--rojo); cursor: pointer; font-size: 0.79rem; font-weight: 600; padding: 0;">
                                        Eliminar
                                    </button>
                                </form>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="vacio-columna">Sin tareas en {{ strtolower($nombreColumna) }}.</div>
                @endforelse
            </div>
        </div>
    @endforeach
</section>

@if (! Auth::user()->esSuperUsuario())
    <div id="modal-horas-tarea" class="modal-fondo" aria-hidden="true">
        <div class="modal-caja">
            <h3 id="modal-titulo-horas">Reportar horas de tarea</h3>
            <p class="texto-suave" style="margin-top: 0; font-size: 0.92rem;">
                Tarea: <strong id="modal-nombre-tarea"></strong><br>
                Encargado de tarea: <strong id="modal-encargado-tarea"></strong><br>
                Tiempo estimado: <strong id="modal-horas-estimadas"></strong> horas
            </p>
            <p id="modal-mensaje-revision" class="alerta alerta-exito oculto" style="padding: 9px 12px; font-size: 0.85rem; margin-bottom: 12px;"></p>

            <form id="form-horas-tarea" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" id="modal-estado-destino" name="estado" value="finalizado">

                <div class="campo-grupo">
                    <label for="modal-horas-reales">Horas reales invertidas</label>
                    <input
                        type="number"
                        id="modal-horas-reales"
                        name="horas_reales"
                        step="0.01"
                        min="0.01"
                        max="9999.99"
                        class="campo-control"
                        placeholder="Ej. 3.5"
                        required
                    >
                    <span id="modal-ayuda-horas" class="ayuda-campo">Se registrará para contrastar lo planeado contra el tiempo real invertido.</span>
                </div>

                <div class="grupo-acciones" style="justify-content: flex-end;">
                    <button type="button" class="btn btn-secundario" onclick="cerrarModalHoras()">Cancelar</button>
                    <button type="submit" id="modal-btn-confirmar" class="btn btn-exito">Confirmar</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@section('scripts')
@if (! Auth::user()->esSuperUsuario())
<script>
    function abrirModalHoras(tareaId, nombreTarea, horasEstimadas, horasReportadas, estadoDestino, encargadoNombre) {
        const modal = document.getElementById('modal-horas-tarea');
        const formulario = document.getElementById('form-horas-tarea');
        const titulo = document.getElementById('modal-titulo-horas');
        const mensajeRevision = document.getElementById('modal-mensaje-revision');
        const ayuda = document.getElementById('modal-ayuda-horas');
        const boton = document.getElementById('modal-btn-confirmar');
        const campoHoras = document.getElementById('modal-horas-reales');

        document.getElementById('modal-nombre-tarea').textContent = nombreTarea;
        document.getElementById('modal-encargado-tarea').textContent = encargadoNombre;
        document.getElementById('modal-horas-estimadas').textContent = horasEstimadas;
        document.getElementById('modal-estado-destino').value = estadoDestino;

        campoHoras.value = horasReportadas || '';
        formulario.action = '/tareas/' + tareaId + '/estado';

        if (estadoDestino === 'en_revision') {
            titulo.textContent = 'Enviar tarea a revisión';
            boton.textContent = 'Enviar a revisión';
            boton.className = 'btn btn-primario';
            mensajeRevision.classList.add('oculto');
            ayuda.textContent = 'Ingresa las horas reales que invertiste para que el encargado del proyecto revise la tarea.';
        } else {
            titulo.textContent = 'Revisar y finalizar tarea';
            boton.textContent = 'Confirmar finalización';
            boton.className = 'btn btn-exito';

            if (horasReportadas) {
                mensajeRevision.textContent = 'Horas reportadas por ' + encargadoNombre + ': ' + horasReportadas + ' h. Revísalas y confirma para finalizar.';
                mensajeRevision.classList.remove('oculto');
                ayuda.textContent = 'Puedes confirmar las horas reportadas o ajustarlas si es necesario.';
            } else {
                mensajeRevision.classList.add('oculto');
                ayuda.textContent = 'Ingresa las horas reales invertidas para contrastar lo planeado contra lo real.';
            }
        }

        modal.classList.add('abierto');
        campoHoras.focus();
    }

    function cerrarModalHoras() {
        document.getElementById('modal-horas-tarea').classList.remove('abierto');
    }

    document.getElementById('modal-horas-tarea').addEventListener('click', function (evento) {
        if (evento.target === this) {
            cerrarModalHoras();
        }
    });
</script>
@endif
@endsection
