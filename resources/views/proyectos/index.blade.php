@extends('layouts.app')

@section('titulo', 'Mis Proyectos - Gestor de Proyectos')

@section('contenido')
<div class="encabezado-pagina">
    <div>
        @if (Auth::user()->esSuperUsuario())
            <h1>Todos los proyectos</h1>
            <p class="subtitulo">Vista global de solo consulta de todos los proyectos de la plataforma.</p>
        @else
            <h1>Mis proyectos</h1>
            <p class="subtitulo">Solo ves los proyectos donde participas como encargado o colaborador.</p>
        @endif
    </div>
    @if (Auth::user()->esSuperUsuario())
        <a href="/admin" class="btn btn-primario">Ir al Panel Administrador</a>
    @else
        <a href="/proyectos/create" class="btn btn-primario">+ Crear proyecto</a>
    @endif
</div>

@if ($proyectos->isEmpty())
    <div class="tarjeta" style="text-align: center; padding: 40px 24px;">
        @if (Auth::user()->esSuperUsuario())
            <h2 style="margin-top: 0;">Aún no hay proyectos registrados en el sistema</h2>
            <p class="texto-suave" style="margin-bottom: 0;">
                Cuando los usuarios creen proyectos aparecerán aquí para su consulta.
            </p>
        @else
            <h2 style="margin-top: 0;">Aún no participas en ningún proyecto</h2>
            <p class="texto-suave" style="margin-bottom: 20px;">
                Crea tu primer proyecto para empezar a organizar tareas y colaborar con tu equipo.
            </p>
            <a href="/proyectos/create" class="btn btn-primario">Crear mi primer proyecto</a>
        @endif
    </div>
@else
    <div class="rejilla-proyectos">
        @foreach ($proyectos as $proyecto)
            @php
                $totalTareas = $proyecto->tareas->count();
                $tareasFinalizadas = $proyecto->tareas->where('estado', 'finalizado')->count();
                $porcentaje = $totalTareas > 0 ? (int) round(($tareasFinalizadas / $totalTareas) * 100) : 0;
                $soyEncargado = $proyecto->esEncargado(Auth::id());
            @endphp

            <article class="tarjeta-proyecto">
                <div>
                    <div class="tarjeta-proyecto-top">
                        <h2>
                            <a href="/proyectos/{{ $proyecto->id }}">{{ $proyecto->nombre }}</a>
                        </h2>
                        <span class="insignia estado-{{ $proyecto->estado }}">{{ $proyecto->etiquetaEstado() }}</span>
                    </div>

                    <p>{{ \Illuminate\Support\Str::limit($proyecto->descripcion, 120) }}</p>
                </div>

                <div>
                    <div class="meta-proyecto" style="margin-bottom: 10px;">
                        @if (Auth::user()->esSuperUsuario())
                            <span class="insignia" style="background: #ffd700; color: #222;">Modo Consulta</span>
                        @else
                            <span class="insignia {{ $soyEncargado ? 'rol-encargado' : 'rol-colaborador' }}">
                                {{ $soyEncargado ? 'Encargado' : 'Colaborador' }}
                            </span>
                        @endif
                        <span>Encargado: <strong>{{ $proyecto->encargado->nombreCompleto() }}</strong></span>
                        <span>{{ $proyecto->colaboradores->count() }} colaborador(es)</span>
                    </div>

                    <div class="progreso-contenedor">
                        <div class="progreso-texto">
                            <span>Progreso de tareas</span>
                            <span>{{ $tareasFinalizadas }}/{{ $totalTareas }} ({{ $porcentaje }}%)</span>
                        </div>
                        <div class="progreso-barra">
                            <div class="progreso-relleno" style="width: {{ $porcentaje }}%;"></div>
                        </div>
                    </div>

                    <div class="grupo-acciones" style="margin-top: 14px;">
                        <a href="/proyectos/{{ $proyecto->id }}" class="btn btn-primario btn-pequeno">Abrir tablero</a>
                        <a href="/proyectos/{{ $proyecto->id }}/historial" class="btn btn-secundario btn-pequeno">Historial</a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection
