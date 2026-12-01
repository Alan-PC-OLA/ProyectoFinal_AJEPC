@extends('layouts.app')

@section('titulo', 'Editar mi perfil - Gestor de Proyectos')

@section('contenido')
<div class="contenedor-estrecho">
    <div class="encabezado-pagina">
        <div>
            <h1>Editar mi perfil</h1>
            <p class="subtitulo">{{ $usuario->nombreCompleto() }} ({{ '@' . $usuario->nombre_usuario }})</p>
        </div>
        <a href="/usuarios/{{ $usuario->id }}" class="btn btn-secundario">Volver al detalle</a>
    </div>

    <div class="tarjeta">
        <form action="/usuarios/{{ $usuario->id }}" method="POST">
            @csrf
            @method('PUT')

            <div class="campo-fila">
                <div class="campo-grupo">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $usuario->nombre) }}" class="campo-control @error('nombre') campo-invalido @enderror" minlength="2" maxlength="100" required>
                    @error('nombre')<span class="error-campo">{{ $message }}</span>@enderror
                </div>

                <div class="campo-grupo">
                    <label for="apellido">Apellido</label>
                    <input type="text" id="apellido" name="apellido" value="{{ old('apellido', $usuario->apellido) }}" class="campo-control @error('apellido') campo-invalido @enderror" minlength="2" maxlength="100" required>
                    @error('apellido')<span class="error-campo">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="campo-grupo">
                <label for="correo">Correo electrónico</label>
                <input type="email" id="correo" name="correo" value="{{ old('correo', $usuario->correo) }}" class="campo-control @error('correo') campo-invalido @enderror" maxlength="150" required>
                @error('correo')<span class="error-campo">{{ $message }}</span>@enderror
            </div>

            <div class="campo-fila">
                <div class="campo-grupo">
                    <label for="nombre_usuario">Nombre de usuario</label>
                    <input type="text" id="nombre_usuario" name="nombre_usuario" value="{{ old('nombre_usuario', $usuario->nombre_usuario) }}" class="campo-control @error('nombre_usuario') campo-invalido @enderror" minlength="3" maxlength="60" required>
                    @error('nombre_usuario')<span class="error-campo">{{ $message }}</span>@enderror
                </div>

                <div class="campo-grupo">
                    <label for="telefono">Teléfono</label>
                    <input type="text" id="telefono" name="telefono" value="{{ old('telefono', $usuario->telefono) }}" class="campo-control @error('telefono') campo-invalido @enderror" minlength="7" maxlength="20" required>
                    @error('telefono')<span class="error-campo">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="campo-fila">
                <div class="campo-grupo">
                    <label for="contrasena">Nueva contraseña (opcional)</label>
                    <input type="password" id="contrasena" name="contrasena" class="campo-control @error('contrasena') campo-invalido @enderror" minlength="6" maxlength="100">
                    <span class="ayuda-campo">Déjalo vacío si deseas mantener la contraseña actual.</span>
                    @error('contrasena')<span class="error-campo">{{ $message }}</span>@enderror
                </div>

                <div class="campo-grupo">
                    <label for="contrasena_confirmation">Confirmar nueva contraseña</label>
                    <input type="password" id="contrasena_confirmation" name="contrasena_confirmation" class="campo-control" minlength="6" maxlength="100">
                </div>
            </div>

            <div class="grupo-acciones">
                <button type="submit" class="btn btn-primario">Actualizar usuario</button>
                <a href="/usuarios/{{ $usuario->id }}" class="btn btn-secundario">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection
