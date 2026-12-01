@extends('layouts.app')

@section('titulo', 'Acceso denegado')

@section('contenido')
<div class="contenedor-estrecho">
    <div class="tarjeta" style="text-align: center; padding: 36px 24px;">
        <span class="insignia estado-en_revision" style="margin-bottom: 10px;">Error 403</span>
        <h1 style="margin: 6px 0 10px;">Acceso restringido</h1>
        <p class="texto-suave" style="margin-bottom: 22px;">
            {{ $exception->getMessage() ?: 'Solo el encargado o los colaboradores asignados pueden acceder a este proyecto.' }}
        </p>
        <a href="/proyectos" class="btn btn-primario">Volver a mis proyectos</a>
    </div>
</div>
@endsection
