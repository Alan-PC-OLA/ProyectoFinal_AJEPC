@extends('layouts.app')

@section('titulo', $tarea->nombre . ' - Tarea')

@section('contenido')
    @php
        $diferencia = $tarea->diferenciaHoras();
    @endphp

    <div class="contenedor-estrecho">
        <div class="encabezado-pagina">
            <div>
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <h1 style="margin: 0;">{{ $tarea->nombre }}</h1>
                    <span class="insignia estado-{{ $tarea->estado }}">{{ $tarea->etiquetaEstado() }}</span>
                </div>
                <p class="subtitulo">
                    Proyecto: <a href="/proyectos/{{ $proyecto->id }}">{{ $proyecto->nombre }}</a>
                </p>
            </div>

            <div class="grupo-acciones">
                @if ($esEncargado && ! Auth::user()->esSuperUsuario())
                    <a href="/tareas/{{ $tarea->id }}/edit" class="btn btn-primario">Editar</a>
                @endif
                <a href="/proyectos/{{ $proyecto->id }}" class="btn btn-secundario">Volver al tablero</a>
                @if (Auth::user()->esSuperUsuario())
                    <a href="/admin" class="btn btn-secundario">Panel Admin</a>
                @endif
            </div>
        </div>

        <div class="tarjeta">
            <span class="metrica-etiqueta">Descripción</span>
            <p style="margin: 6px 0 18px;">{{ $tarea->descripcion }}</p>

            <div class="tablero-metricas" style="margin-top: 0; padding-top: 14px;">
                <div class="metrica-caja">
                    <span class="metrica-etiqueta">Encargado asignado</span>
                    <span class="metrica-valor" style="font-size: 0.96rem;">
                        {{ $tarea->encargado ? $tarea->encargado->nombreCompleto() : 'Sin asignar' }}
                    </span>
                </div>

                <div class="metrica-caja">
                    <span class="metrica-etiqueta">Horas estimadas</span>
                    <span class="metrica-valor">{{ number_format($tarea->horas_estimadas, 2) }} h</span>
                </div>

                <div class="metrica-caja">
                    <span class="metrica-etiqueta">Horas reales invertidas</span>
                    <span class="metrica-valor">
                        {{ !is_null($tarea->horas_reales) ? number_format($tarea->horas_reales, 2) . ' h' : 'Pendiente' }}
                    </span>
                </div>

                <div class="metrica-caja">
                    <span class="metrica-etiqueta">Contraste planeado vs real</span>
                    <span class="metrica-valor" style="font-size: 0.95rem;">
                        @if (is_null($diferencia))
                            Se calcula al finalizar
                        @elseif ($diferencia < 0)
                            <span class="insignia contraste-ahorro">Ahorro de {{ number_format(abs($diferencia), 2) }} h</span>
                        @elseif ($diferencia > 0)
                            <span class="insignia contraste-exceso">Exceso de +{{ number_format($diferencia, 2) }} h</span>
                        @else
                            <span class="insignia contraste-exacto">Exacto a lo planeado</span>
                        @endif
                    </span>
                </div>
            </div>
        </div>

        @if (!Auth::user()->esSuperUsuario())
            <div class="tarjeta">
                <h3 style="margin-top: 0;">Asignación de tarea</h3>

                @if ($esEncargado)
                    <form action="/tareas/{{ $tarea->id }}/asignar" method="POST" class="form-inline">
                        @csrf
                        @method('PUT')
                        <select name="encargado_id" class="campo-control">
                            <option value="">Sin asignar</option>
                            @foreach ($miembros as $miembro)
                                <option value="{{ $miembro->id }}"
                                    {{ (int) $tarea->encargado_id === (int) $miembro->id ? 'selected' : '' }}>
                                    {{ $miembro->nombreCompleto() }} ({{ '@' . $miembro->nombre_usuario }})
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-primario btn-pequeno">Guardar asignación</button>
                    </form>
                @elseif ($tarea->estado !== 'finalizado' && is_null($tarea->encargado_id))
                    <form action="/tareas/{{ $tarea->id }}/asignar" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="encargado_id" value="{{ Auth::id() }}">
                        <button type="submit" class="btn btn-primario btn-pequeno">Asignarme esta tarea</button>
                    </form>
                @else
                    <p class="texto-suave" style="margin: 0;">
                        @if ($tarea->estado === 'finalizado')
                            No se puede reasignar una tarea finalizada.
                        @elseif ((int) $tarea->encargado_id === (int) Auth::id())
                            Esta tarea ya está asignada a ti.
                        @else
                            Esta tarea ya está asignada a {{ $tarea->encargado->nombreCompleto() }}.
                        @endif
                    </p>
                @endif
            </div>

            @php
                $puedeCambiarEstadoDetalle = $esEncargado || ($tarea->estado !== 'finalizado' && (int) $tarea->encargado_id === (int) Auth::id());
            @endphp
            @if ($puedeCambiarEstadoDetalle)
                <div class="tarjeta">
                    <h3 style="margin-top: 0;">Cambiar estado de la tarea</h3>
                    <p class="texto-suave" style="margin-top: 0; font-size: 0.9rem;">
                        Puedes avanzar o retroceder de estado. Al pasar a En revisión, el encargado de la tarea reporta las horas reales invertidas para que el encargado del proyecto las revise y finalice.
                    </p>

                    <form action="/tareas/{{ $tarea->id }}/estado" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="campo-fila">
                            <div class="campo-grupo">
                                <label for="estado_detalle">Nuevo estado</label>
                                <select id="estado_detalle" name="estado" class="campo-control" required>
                                    @foreach (\App\Models\Tarea::ESTADOS as $clave => $etiqueta)
                                        @if ($clave !== 'finalizado' || $esEncargado)
                                            <option value="{{ $clave }}"
                                                {{ $tarea->estado === $clave ? 'selected' : '' }}>
                                                {{ $etiqueta }}
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>

                            <div id="bloque-horas-detalle"
                                class="campo-grupo {{ in_array($tarea->estado, ['en_revision', 'finalizado'], true) ? '' : 'oculto' }}">
                                <label for="horas_reales_detalle">Horas reales invertidas</label>
                                <input type="number" id="horas_reales_detalle" name="horas_reales"
                                    value="{{ old('horas_reales', $tarea->horas_reales) }}" step="0.01"
                                    min="0.01" max="9999.99" class="campo-control" placeholder="Ej. 3.5">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primario">Actualizar estado</button>
                    </form>
                </div>
            @elseif ($tarea->estado !== 'finalizado')
                <div class="tarjeta">
                    <p class="texto-suave" style="margin: 0;">
                        {{ is_null($tarea->encargado_id) ? 'Debes asignarte esta tarea primero para poder mover su estado.' : 'Solo el encargado asignado a esta tarea o el encargado del proyecto pueden cambiar su estado.' }}
                    </p>
                </div>
            @endif
        @else
            <div class="tarjeta">
                <span class="insignia estado-en_revision">Modo Administrador</span>
                <p class="texto-suave" style="margin: 8px 0 0;">
                    El superusuario cuenta con permisos de solo lectura para auditar esta tarea y no puede alterar sus
                    estados ni sus asignaciones.
                </p>
            </div>
        @endif
    </div>
@endsection

@section('scripts')
    @if (! Auth::user()->esSuperUsuario() && ($esEncargado || ($tarea->estado !== 'finalizado' && (int) $tarea->encargado_id === (int) Auth::id())))
        <script>
            (function() {
                const selector = document.getElementById('estado_detalle');
                const bloque = document.getElementById('bloque-horas-detalle');
                const campo = document.getElementById('horas_reales_detalle');
                if (!selector || !bloque || !campo) return;

                function sincronizar() {
                    const requiereHoras = selector.value === 'en_revision' || selector.value === 'finalizado';
                    bloque.classList.toggle('oculto', !requiereHoras);
                    campo.required = requiereHoras;
                }

                selector.addEventListener('change', sincronizar);
                sincronizar();
            })();
        </script>
    @endif
@endsection
