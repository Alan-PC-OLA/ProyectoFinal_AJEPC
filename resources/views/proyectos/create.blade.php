@extends('layouts.app')

@section('titulo', 'Crear proyecto - Gestor de Proyectos')

@section('contenido')
<div class="contenedor-estrecho">
    <div class="encabezado-pagina">
        <div>
            <h1>Nuevo proyecto</h1>
            <p class="subtitulo">Al crear el proyecto quedarás asignado automáticamente como encargado.</p>
        </div>
        <a href="/proyectos" class="btn btn-secundario">Volver a proyectos</a>
    </div>

    <div class="tarjeta">
        <form action="/proyectos" method="POST">
            @csrf

            <div class="campo-grupo">
                <label for="nombre">Nombre del proyecto</label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    value="{{ old('nombre') }}"
                    class="campo-control @error('nombre') campo-invalido @enderror"
                    minlength="3"
                    maxlength="150"
                    placeholder="Ej. Sistema de Ventas Web"
                    required
                >
                @error('nombre')<span class="error-campo">{{ $message }}</span>@enderror
            </div>

            <div class="campo-grupo">
                <label for="descripcion">Descripción</label>
                <textarea
                    id="descripcion"
                    name="descripcion"
                    rows="4"
                    class="campo-control @error('descripcion') campo-invalido @enderror"
                    minlength="5"
                    maxlength="2000"
                    placeholder="Describe el objetivo y alcance del proyecto..."
                    required
                >{{ old('descripcion') }}</textarea>
                @error('descripcion')<span class="error-campo">{{ $message }}</span>@enderror
            </div>

            <div class="campo-grupo">
                <label for="estado">Estado inicial</label>
                <select id="estado" name="estado" class="campo-control @error('estado') campo-invalido @enderror" required>
                    <option value="agendado" {{ old('estado', 'agendado') === 'agendado' ? 'selected' : '' }}>Agendado</option>
                    <option value="en_proceso" {{ old('estado') === 'en_proceso' ? 'selected' : '' }}>En proceso</option>
                </select>
                <span class="ayuda-campo">Un proyecto solo puede finalizarse cuando todas sus tareas estén terminadas.</span>
                @error('estado')<span class="error-campo">{{ $message }}</span>@enderror
            </div>

            @if ($usuarios->isNotEmpty())
                <div class="campo-grupo">
                    <label>Colaboradores iniciales (opcional)</label>
                    <div class="lista-checkbox">
                        @foreach ($usuarios as $usuario)
                            <label class="item-checkbox">
                                <input
                                    type="checkbox"
                                    name="colaboradores[]"
                                    value="{{ $usuario->id }}"
                                    {{ in_array($usuario->id, old('colaboradores', [])) ? 'checked' : '' }}
                                >
                                <span>{{ $usuario->nombreCompleto() }} ({{ '@' . $usuario->nombre_usuario }})</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grupo-acciones">
                <button type="submit" class="btn btn-primario">Crear proyecto</button>
                <a href="/proyectos" class="btn btn-secundario">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection
