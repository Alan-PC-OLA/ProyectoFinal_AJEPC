@extends('layouts.app')

@section('titulo', 'Nueva tarea - ' . $proyecto->nombre)

@section('contenido')
<div class="contenedor-estrecho">
    <div class="encabezado-pagina">
        <div>
            <h1>Nueva tarea</h1>
            <p class="subtitulo">Proyecto: {{ $proyecto->nombre }}</p>
        </div>
        <a href="/proyectos/{{ $proyecto->id }}" class="btn btn-secundario">Volver al tablero</a>
    </div>

    <div class="tarjeta">
        <form action="/proyectos/{{ $proyecto->id }}/tareas" method="POST">
            @csrf

            <div class="campo-grupo">
                <label for="nombre">Nombre de la tarea</label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    value="{{ old('nombre') }}"
                    class="campo-control @error('nombre') campo-invalido @enderror"
                    minlength="3"
                    maxlength="150"
                    placeholder="Ej. Diseñar formulario de registro"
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
                    placeholder="Describe qué se debe realizar en esta tarea..."
                    required
                >{{ old('descripcion') }}</textarea>
                @error('descripcion')<span class="error-campo">{{ $message }}</span>@enderror
            </div>

            <div class="campo-fila">
                <div class="campo-grupo">
                    <label for="estado">Estado inicial</label>
                    <select id="estado" name="estado" class="campo-control @error('estado') campo-invalido @enderror" required>
                        <option value="agendado" selected>Agendado</option>
                    </select>
                    @error('estado')<span class="error-campo">{{ $message }}</span>@enderror
                </div>

                <div class="campo-grupo">
                    <label for="horas_estimadas">Horas estimadas</label>
                    <input
                        type="number"
                        id="horas_estimadas"
                        name="horas_estimadas"
                        value="{{ old('horas_estimadas') }}"
                        step="0.01"
                        min="0.01"
                        max="9999.99"
                        class="campo-control @error('horas_estimadas') campo-invalido @enderror"
                        placeholder="Ej. 4.5"
                        required
                    >
                    @error('horas_estimadas')<span class="error-campo">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="campo-grupo">
                <label for="encargado_id">Encargado de la tarea (opcional)</label>
                <select id="encargado_id" name="encargado_id" class="campo-control @error('encargado_id') campo-invalido @enderror">
                    <option value="">Sin asignar</option>
                    @foreach ($miembros as $miembro)
                        <option value="{{ $miembro->id }}" {{ (string) old('encargado_id') === (string) $miembro->id ? 'selected' : '' }}>
                            {{ $miembro->nombreCompleto() }} ({{ '@' . $miembro->nombre_usuario }})
                        </option>
                    @endforeach
                </select>
                <span class="ayuda-campo">Puedes asignarla a cualquier integrante del proyecto o dejarla sin asignar.</span>
                @error('encargado_id')<span class="error-campo">{{ $message }}</span>@enderror
            </div>

            <div class="grupo-acciones">
                <button type="submit" class="btn btn-primario">Crear tarea</button>
                <a href="/proyectos/{{ $proyecto->id }}" class="btn btn-secundario">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection
