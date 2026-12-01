@extends('layouts.app')

@section('titulo', 'Historial - ' . $proyecto->nombre)

@section('contenido')
<div class="encabezado-pagina">
    <div>
        <h1>Historial del proyecto</h1>
        <p class="subtitulo">{{ $proyecto->nombre }} &mdash; Registro cronológico de acciones del equipo.</p>
    </div>
    <a href="/proyectos/{{ $proyecto->id }}" class="btn btn-primario">Volver al tablero</a>
</div>

@if ($historiales->isEmpty())
    <div class="tarjeta" style="text-align: center;">
        <p class="texto-suave">Todavía no hay movimientos registrados en este proyecto.</p>
    </div>
@else
    <div class="linea-tiempo">
        @foreach ($historiales as $registro)
            <article class="evento-historial">
                <div class="evento-usuario">
                    @if ($registro->usuario)
                        <span class="avatar avatar-pequeno" style="margin-top: 2px;">{{ $registro->usuario->iniciales() }}</span>
                    @else
                        <span class="avatar avatar-pequeno" style="margin-top: 2px;">?</span>
                    @endif

                    <div>
                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 4px;">
                            <strong>{{ $registro->usuario ? $registro->usuario->nombreCompleto() : 'Usuario eliminado' }}</strong>
                            @if ($registro->usuario)
                                <span class="texto-suave" style="font-size: 0.85rem;">({{ '@' . $registro->usuario->nombre_usuario }})</span>
                            @endif
                            <span class="insignia estado-en_proceso">{{ $registro->accion }}</span>
                        </div>
                        <p style="margin: 0; font-size: 0.93rem;">{{ $registro->detalle }}</p>
                    </div>
                </div>

                <span class="evento-fecha">
                    {{ $registro->created_at->format('d/m/Y H:i') }}
                </span>
            </article>
        @endforeach
    </div>
@endif
@endsection
