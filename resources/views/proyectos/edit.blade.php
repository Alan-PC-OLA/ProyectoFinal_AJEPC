@extends('layouts.app')

@section('titulo', 'Editar proyecto - ' . $proyecto->nombre)

@section('contenido')
<div class="contenedor-estrecho">
    <div class="encabezado-pagina">
        <div>
            <h1>Editar proyecto</h1>
            <p class="subtitulo">{{ $proyecto->nombre }}</p>
        </div>
        <a href="/proyectos/{{ $proyecto->id }}" class="btn btn-secundario">Volver al tablero</a>
    </div>

    <div class="tarjeta">
        <form action="/proyectos/{{ $proyecto->id }}" method="POST">
            @csrf
            @method('PUT')

            <div class="campo-grupo">
                <label for="nombre">Nombre del proyecto</label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    value="{{ old('nombre', $proyecto->nombre) }}"
                    class="campo-control @error('nombre') campo-invalido @enderror"
                    minlength="3"
                    maxlength="150"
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
                    required
                >{{ old('descripcion', $proyecto->descripcion) }}</textarea>
                @error('descripcion')<span class="error-campo">{{ $message }}</span>@enderror
            </div>

            <div class="campo-grupo">
                <label for="estado">Estado del proyecto</label>
                <select id="estado" name="estado" class="campo-control @error('estado') campo-invalido @enderror" required>
                    @foreach (\App\Models\Proyecto::ESTADOS as $clave => $etiqueta)
                        @php
                            $deshabilitarFinalizado = $clave === 'finalizado' && ! $proyecto->puedeFinalizarse();
                        @endphp
                        <option value="{{ $clave }}" {{ old('estado', $proyecto->estado) === $clave ? 'selected' : '' }} {{ $deshabilitarFinalizado ? 'disabled' : '' }}>
                            {{ $etiqueta }}{{ $deshabilitarFinalizado ? ' (termina todas las tareas primero)' : '' }}
                        </option>
                    @endforeach
                </select>
                @if (! $proyecto->puedeFinalizarse())
                    <span class="ayuda-campo">Nota: Para pasar a "Finalizado", el proyecto debe tener tareas y todas deben estar finalizadas.</span>
                @endif
                @error('estado')<span class="error-campo">{{ $message }}</span>@enderror
            </div>

            <div class="grupo-acciones">
                <button type="submit" class="btn btn-primario">Guardar cambios</button>
                <a href="/proyectos/{{ $proyecto->id }}" class="btn btn-secundario">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection
