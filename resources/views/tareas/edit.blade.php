@extends('layouts.app')

@section('titulo', 'Editar tarea - ' . $tarea->nombre)

@section('contenido')
<div class="contenedor-estrecho">
    <div class="encabezado-pagina">
        <div>
            <h1>Editar tarea</h1>
            <p class="subtitulo">Proyecto: {{ $proyecto->nombre }}</p>
        </div>
        <a href="/proyectos/{{ $proyecto->id }}" class="btn btn-secundario">Volver al tablero</a>
    </div>

    <div class="tarjeta">
        <form action="/tareas/{{ $tarea->id }}" method="POST">
            @csrf
            @method('PUT')

            <div class="campo-grupo">
                <label for="nombre">Nombre de la tarea</label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    value="{{ old('nombre', $tarea->nombre) }}"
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
                >{{ old('descripcion', $tarea->descripcion) }}</textarea>
                @error('descripcion')<span class="error-campo">{{ $message }}</span>@enderror
            </div>

            <div class="campo-fila">
                <div class="campo-grupo">
                    <label for="estado">Estado</label>
                    <select id="estado" name="estado" class="campo-control @error('estado') campo-invalido @enderror" required>
                        @foreach (\App\Models\Tarea::ESTADOS as $clave => $etiqueta)
                            <option value="{{ $clave }}" {{ old('estado', $tarea->estado) === $clave ? 'selected' : '' }}>
                                {{ $etiqueta }}
                            </option>
                        @endforeach
                    </select>
                    @error('estado')<span class="error-campo">{{ $message }}</span>@enderror
                </div>

                <div class="campo-grupo">
                    <label for="horas_estimadas">Horas estimadas</label>
                    <input
                        type="number"
                        id="horas_estimadas"
                        name="horas_estimadas"
                        value="{{ old('horas_estimadas', $tarea->horas_estimadas) }}"
                        step="0.01"
                        min="0.01"
                        max="9999.99"
                        class="campo-control @error('horas_estimadas') campo-invalido @enderror"
                        required
                    >
                    @error('horas_estimadas')<span class="error-campo">{{ $message }}</span>@enderror
                </div>
            </div>

            <div id="bloque-horas-reales" class="campo-grupo {{ in_array(old('estado', $tarea->estado), ['en_revision', 'finalizado'], true) ? '' : 'oculto' }}">
                <label for="horas_reales">Horas reales invertidas</label>
                <input
                    type="number"
                    id="horas_reales"
                    name="horas_reales"
                    value="{{ old('horas_reales', $tarea->horas_reales) }}"
                    step="0.01"
                    min="0.01"
                    max="9999.99"
                    class="campo-control @error('horas_reales') campo-invalido @enderror"
                    placeholder="Obligatorio al enviar a revisión o finalizar"
                >
                <span class="ayuda-campo">Al pasar a En revisión, el encargado de la tarea registra las horas reales invertidas para que el encargado del proyecto las revise y finalice.</span>
                @error('horas_reales')<span class="error-campo">{{ $message }}</span>@enderror
            </div>

            <div class="campo-grupo">
                <label for="encargado_id">Encargado de la tarea</label>
                <select id="encargado_id" name="encargado_id" class="campo-control @error('encargado_id') campo-invalido @enderror">
                    <option value="">Sin asignar</option>
                    @foreach ($miembros as $miembro)
                        <option value="{{ $miembro->id }}" {{ (string) old('encargado_id', $tarea->encargado_id) === (string) $miembro->id ? 'selected' : '' }}>
                            {{ $miembro->nombreCompleto() }} ({{ '@' . $miembro->nombre_usuario }})
                        </option>
                    @endforeach
                </select>
                @error('encargado_id')<span class="error-campo">{{ $message }}</span>@enderror
            </div>

            <div class="grupo-acciones">
                <button type="submit" class="btn btn-primario">Guardar cambios</button>
                <a href="/tareas/{{ $tarea->id }}" class="btn btn-secundario">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const selectorEstado = document.getElementById('estado');
        const bloqueHorasReales = document.getElementById('bloque-horas-reales');
        const campoHorasReales = document.getElementById('horas_reales');

        function actualizarCampoHoras() {
            const requiereHoras = selectorEstado.value === 'en_revision' || selectorEstado.value === 'finalizado';
            bloqueHorasReales.classList.toggle('oculto', !requiereHoras);
            campoHorasReales.required = requiereHoras;
        }

        selectorEstado.addEventListener('change', actualizarCampoHoras);
        actualizarCampoHoras();
    })();
</script>
@endsection
