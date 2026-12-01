<?php

namespace Tests\Feature;

use App\Models\Historial;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GestorProyectosTest extends TestCase
{
    use RefreshDatabase;

    private function crearUsuario(array $datos = []): Usuario
    {
        static $contador = 1;
        $indice = $contador++;

        $esAdmin = $datos['es_admin'] ?? false;
        $estaRestringido = $datos['esta_restringido'] ?? false;
        $motivoRestriccion = $datos['motivo_restriccion'] ?? null;
        unset($datos['es_admin'], $datos['esta_restringido'], $datos['motivo_restriccion']);

        $usuario = Usuario::create(array_merge([
            'nombre' => 'Usuario',
            'apellido' => 'Prueba',
            'correo' => "usuario{$indice}@ejemplo.com",
            'nombre_usuario' => "usuario{$indice}",
            'telefono' => '5512345678',
            'contrasena' => Hash::make('password123'),
        ], $datos));

        if ($esAdmin || $estaRestringido || ! is_null($motivoRestriccion)) {
            $usuario->es_admin = $esAdmin;
            $usuario->esta_restringido = $estaRestringido;
            $usuario->motivo_restriccion = $motivoRestriccion;
            $usuario->save();
        }

        return $usuario;
    }

    public function test_01_redirecciones_de_ruta_raiz_segun_rol(): void
    {
        $this->get('/')->assertRedirect('/login');

        $regular = $this->crearUsuario();
        $this->actingAs($regular);
        $this->get('/')->assertRedirect('/proyectos');

        $admin = $this->crearUsuario(['es_admin' => true]);
        $this->actingAs($admin);
        $this->get('/')->assertRedirect('/admin');
    }

    public function test_02_validaciones_estrictas_de_registro_y_registro_exitoso(): void
    {
        $this->post('/registro', [
            'nombre' => '   ',
            'apellido' => '',
            'correo' => '   ',
            'nombre_usuario' => '   ',
            'telefono' => '   ',
            'contrasena' => '',
            'contrasena_confirmation' => '',
        ])->assertSessionHasErrors([
            'nombre',
            'apellido',
            'correo',
            'nombre_usuario',
            'telefono',
            'contrasena',
        ]);

        $this->post('/registro', [
            'nombre' => 'Juan123',
            'apellido' => 'Perez99',
            'correo' => 'correo-invalido',
            'nombre_usuario' => 'juan perez',
            'telefono' => 'abc123',
            'contrasena' => '123',
            'contrasena_confirmation' => '456',
        ])->assertSessionHasErrors([
            'nombre',
            'apellido',
            'correo',
            'nombre_usuario',
            'telefono',
            'contrasena',
        ]);

        $this->post('/registro', [
            'nombre' => 'Lucía',
            'apellido' => 'Mendoza',
            'correo' => 'lucia@ejemplo.com',
            'nombre_usuario' => 'luciam',
            'telefono' => '5598765432',
            'contrasena' => 'secreta123',
            'contrasena_confirmation' => 'secreta123',
        ])->assertRedirect('/proyectos');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('usuarios', [
            'correo' => 'lucia@ejemplo.com',
            'nombre_usuario' => 'luciam',
            'es_admin' => 0,
            'esta_restringido' => 0,
        ]);

        $this->post('/logout');
        $this->post('/registro', [
            'nombre' => 'Otra',
            'apellido' => 'Persona',
            'correo' => 'lucia@ejemplo.com',
            'nombre_usuario' => 'luciam',
            'telefono' => '5511223344',
            'contrasena' => 'secreta123',
            'contrasena_confirmation' => 'secreta123',
        ])->assertSessionHasErrors(['correo', 'nombre_usuario']);
    }

    public function test_03_login_con_correo_y_usuario_rechazo_de_credenciales_y_logout(): void
    {
        $usuario = $this->crearUsuario([
            'correo' => 'mateo@ejemplo.com',
            'nombre_usuario' => 'mateog',
            'contrasena' => Hash::make('clave2026'),
        ]);

        $this->post('/login', [
            'acceso' => '  ',
            'contrasena' => '',
        ])->assertSessionHasErrors(['acceso', 'contrasena']);
        $this->assertGuest();

        $this->post('/login', [
            'acceso' => 'mateo@ejemplo.com',
            'contrasena' => 'incorrecta',
        ])->assertSessionHasErrors(['acceso']);
        $this->assertGuest();

        $this->post('/login', [
            'acceso' => 'mateo@ejemplo.com',
            'contrasena' => 'clave2026',
        ])->assertRedirect('/proyectos');
        $this->assertAuthenticatedAs($usuario);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', [
            'acceso' => 'mateog',
            'contrasena' => 'clave2026',
        ])->assertRedirect('/proyectos');
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_04_crud_usuarios_propiedad_de_cuenta_y_proteccion_contra_terceros(): void
    {
        $admin = $this->crearUsuario(['nombre' => 'Admin', 'nombre_usuario' => 'adminsys', 'es_admin' => true]);
        $elena = $this->crearUsuario(['nombre' => 'Elena', 'nombre_usuario' => 'elena']);
        $pedro = $this->crearUsuario(['nombre' => 'Pedro', 'nombre_usuario' => 'pedro']);

        $this->actingAs($elena);

        $this->get('/usuarios')->assertOk()->assertDontSee('@adminsys');
        $this->get("/usuarios/{$admin->id}")->assertForbidden();
        $this->get("/usuarios/{$admin->id}/edit")->assertForbidden();
        $this->delete("/usuarios/{$admin->id}")->assertForbidden();

        $this->get("/usuarios/{$pedro->id}")->assertOk()->assertSee('Pedro Prueba');
        $this->get("/usuarios/{$pedro->id}/edit")->assertForbidden();
        $this->put("/usuarios/{$pedro->id}", [
            'nombre' => 'Alterado',
            'apellido' => 'Prueba',
            'correo' => $pedro->correo,
            'nombre_usuario' => $pedro->nombre_usuario,
            'telefono' => '5599887766',
        ])->assertForbidden();
        $this->delete("/usuarios/{$pedro->id}")->assertForbidden();

        $this->get("/usuarios/{$elena->id}/edit")->assertOk();
        $this->put("/usuarios/{$elena->id}", [
            'nombre' => 'Elena',
            'apellido' => 'Márquez',
            'correo' => $elena->correo,
            'nombre_usuario' => $elena->nombre_usuario,
            'telefono' => '5599887766',
            'contrasena' => 'nuevaclave99',
            'contrasena_confirmation' => 'nuevaclave99',
        ])->assertRedirect("/usuarios/{$elena->id}");

        $elena->refresh();
        $this->assertEquals('Márquez', $elena->apellido);
        $this->assertTrue(Hash::check('nuevaclave99', $elena->contrasena));

        Proyecto::create([
            'nombre' => 'Proyecto Elena',
            'descripcion' => 'Descripción válida del proyecto.',
            'estado' => 'agendado',
            'encargado_id' => $elena->id,
        ]);

        $this->delete("/usuarios/{$elena->id}")
            ->assertRedirect("/usuarios/{$elena->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('usuarios', ['id' => $elena->id]);

        $this->actingAs($admin);
        $this->get('/usuarios')->assertOk()->assertSee('Elena Márquez');
        $this->get("/usuarios/{$pedro->id}/edit")->assertRedirect("/usuarios/{$pedro->id}")->assertSessionHas('error');
        $this->delete("/usuarios/{$pedro->id}")->assertRedirect('/usuarios')->assertSessionHas('error');

        $this->actingAs($pedro);
        $this->delete("/usuarios/{$pedro->id}")
            ->assertRedirect('/login')
            ->assertSessionHas('exito');
        $this->assertGuest();
        $this->assertDatabaseMissing('usuarios', ['id' => $pedro->id]);
    }

    public function test_05_validaciones_estrictas_de_proyectos(): void
    {
        $usuario = $this->crearUsuario();
        $this->actingAs($usuario);

        $this->post('/proyectos', [
            'nombre' => '  ',
            'descripcion' => '  ',
            'estado' => 'finalizado',
        ])->assertSessionHasErrors(['nombre', 'descripcion', 'estado']);

        $this->post('/proyectos', [
            'nombre' => 'AB',
            'descripcion' => '123',
            'estado' => 'inventado',
        ])->assertSessionHasErrors(['nombre', 'descripcion', 'estado']);
    }

    public function test_06_creacion_de_proyecto_asigna_encargado_y_colaboradores_iniciales(): void
    {
        $creador = $this->crearUsuario(['nombre' => 'Ana']);
        $colab = $this->crearUsuario(['nombre' => 'Carlos']);
        $admin = $this->crearUsuario(['es_admin' => true]);

        $this->actingAs($creador);
        $this->post('/proyectos', [
            'nombre' => 'Tablero Trello',
            'descripcion' => 'Proyecto colaborativo para gestión de equipo.',
            'estado' => 'en_proceso',
            'colaboradores' => [$colab->id, $admin->id],
        ])->assertRedirect();

        $proyecto = Proyecto::firstOrFail();
        $this->assertEquals($creador->id, $proyecto->encargado_id);
        $this->assertEquals('en_proceso', $proyecto->estado);
        $this->assertTrue($proyecto->colaboradores()->where('usuarios.id', $colab->id)->exists());
        $this->assertFalse($proyecto->colaboradores()->where('usuarios.id', $admin->id)->exists());
    }

    public function test_07_acceso_exclusivo_a_proyectos_donde_eres_encargado_o_colaborador(): void
    {
        $encargado = $this->crearUsuario();
        $colaborador = $this->crearUsuario();
        $externo = $this->crearUsuario();

        $proyecto = Proyecto::create([
            'nombre' => 'Proyecto Privado',
            'descripcion' => 'Solo visible para el equipo.',
            'estado' => 'agendado',
            'encargado_id' => $encargado->id,
        ]);
        $proyecto->colaboradores()->attach($colaborador->id);

        $tarea = Tarea::create([
            'proyecto_id' => $proyecto->id,
            'nombre' => 'Tarea Privada',
            'descripcion' => 'Solo miembros pueden verla.',
            'estado' => 'agendado',
            'horas_estimadas' => 3,
        ]);

        $this->actingAs($externo);
        $this->get('/proyectos')->assertOk()->assertDontSee('Proyecto Privado');
        $this->get("/proyectos/{$proyecto->id}")->assertForbidden();
        $this->get("/proyectos/{$proyecto->id}/edit")->assertForbidden();
        $this->put("/proyectos/{$proyecto->id}", ['nombre' => 'X', 'descripcion' => 'XXXXX', 'estado' => 'agendado'])->assertForbidden();
        $this->delete("/proyectos/{$proyecto->id}")->assertForbidden();
        $this->put("/proyectos/{$proyecto->id}/estado", ['estado' => 'en_proceso'])->assertForbidden();
        $this->post("/proyectos/{$proyecto->id}/colaboradores", ['usuario_id' => $externo->id])->assertForbidden();
        $this->get("/proyectos/{$proyecto->id}/historial")->assertForbidden();
        $this->get("/proyectos/{$proyecto->id}/tareas/create")->assertForbidden();
        $this->post("/proyectos/{$proyecto->id}/tareas", ['nombre' => 'T1', 'descripcion' => 'Desc1', 'estado' => 'agendado', 'horas_estimadas' => 2])->assertForbidden();
        $this->get("/tareas/{$tarea->id}")->assertForbidden();
        $this->get("/tareas/{$tarea->id}/edit")->assertForbidden();
        $this->put("/tareas/{$tarea->id}/estado", ['estado' => 'en_proceso'])->assertForbidden();
        $this->put("/tareas/{$tarea->id}/asignar", ['encargado_id' => $externo->id])->assertForbidden();
        $this->delete("/tareas/{$tarea->id}")->assertForbidden();

        $this->actingAs($colaborador);
        $this->get('/proyectos')->assertOk()->assertSee('Proyecto Privado');
        $this->get("/proyectos/{$proyecto->id}")->assertOk();
        $this->get("/tareas/{$tarea->id}")->assertOk();
    }

    public function test_08_solo_el_encargado_agrega_o_elimina_colaboradores_y_desasigna_sus_tareas(): void
    {
        $encargado = $this->crearUsuario();
        $colab = $this->crearUsuario();
        $nuevo = $this->crearUsuario();
        $restringido = $this->crearUsuario(['esta_restringido' => true, 'motivo_restriccion' => 'Sanción']);
        $admin = $this->crearUsuario(['es_admin' => true]);

        $proyecto = Proyecto::create([
            'nombre' => 'App Móvil',
            'descripcion' => 'Desarrollo móvil.',
            'estado' => 'agendado',
            'encargado_id' => $encargado->id,
        ]);
        $proyecto->colaboradores()->attach($colab->id);

        $tarea = Tarea::create([
            'proyecto_id' => $proyecto->id,
            'encargado_id' => $colab->id,
            'nombre' => 'Pantalla login',
            'descripcion' => 'Diseñar pantalla.',
            'estado' => 'en_proceso',
            'horas_estimadas' => 4,
        ]);

        $this->actingAs($colab);
        $this->post("/proyectos/{$proyecto->id}/colaboradores", ['usuario_id' => $nuevo->id])->assertSessionHas('error');
        $this->delete("/proyectos/{$proyecto->id}/colaboradores/{$colab->id}")->assertSessionHas('error');

        $this->actingAs($encargado);
        $this->post("/proyectos/{$proyecto->id}/colaboradores", ['usuario_id' => $admin->id])->assertSessionHas('error');
        $this->post("/proyectos/{$proyecto->id}/colaboradores", ['usuario_id' => $restringido->id])->assertSessionHas('error');
        $this->post("/proyectos/{$proyecto->id}/colaboradores", ['usuario_id' => $encargado->id])->assertSessionHas('error');
        $this->post("/proyectos/{$proyecto->id}/colaboradores", ['usuario_id' => $colab->id])->assertSessionHas('error');

        $this->post("/proyectos/{$proyecto->id}/colaboradores", ['usuario_id' => $nuevo->id])->assertSessionHas('exito');
        $this->assertTrue($proyecto->colaboradores()->where('usuarios.id', $nuevo->id)->exists());

        $this->delete("/proyectos/{$proyecto->id}/colaboradores/{$colab->id}")->assertSessionHas('exito');
        $this->assertFalse($proyecto->colaboradores()->where('usuarios.id', $colab->id)->exists());
        $this->assertNull($tarea->fresh()->encargado_id);
    }

    public function test_09_validaciones_estrictas_de_tareas_y_horas(): void
    {
        $encargado = $this->crearUsuario();
        $proyecto = Proyecto::create([
            'nombre' => 'Proyecto Validación',
            'descripcion' => 'Pruebas de formularios de tareas.',
            'estado' => 'agendado',
            'encargado_id' => $encargado->id,
        ]);

        $this->actingAs($encargado);

        $this->post("/proyectos/{$proyecto->id}/tareas", [
            'nombre' => '  ',
            'descripcion' => '  ',
            'estado' => 'finalizado',
            'horas_estimadas' => 0,
        ])->assertSessionHasErrors(['nombre', 'descripcion', 'estado', 'horas_estimadas']);

        $this->post("/proyectos/{$proyecto->id}/tareas", [
            'nombre' => 'Tarea válida',
            'descripcion' => 'Descripción válida',
            'estado' => 'agendado',
            'horas_estimadas' => -5,
        ])->assertSessionHasErrors(['horas_estimadas']);

        $this->post("/proyectos/{$proyecto->id}/tareas", [
            'nombre' => 'Tarea válida',
            'descripcion' => 'Descripción válida',
            'estado' => 'agendado',
            'horas_estimadas' => 'abc',
        ])->assertSessionHasErrors(['horas_estimadas']);
    }

    public function test_10_estados_de_tarea_retroceso_y_cierre_exclusivo_del_encargado(): void
    {
        $encargado = $this->crearUsuario();
        $colaborador = $this->crearUsuario();
        $otroColab = $this->crearUsuario();

        $proyecto = Proyecto::create([
            'nombre' => 'Flujo Kanban',
            'descripcion' => 'Validar 4 estados y retrocesos.',
            'estado' => 'en_proceso',
            'encargado_id' => $encargado->id,
        ]);
        $proyecto->colaboradores()->attach([$colaborador->id, $otroColab->id]);

        $tarea = Tarea::create([
            'proyecto_id' => $proyecto->id,
            'encargado_id' => $colaborador->id,
            'nombre' => 'API REST',
            'descripcion' => 'Construir endpoints.',
            'estado' => 'agendado',
            'horas_estimadas' => 5,
        ]);

        $tareaSinAsignar = Tarea::create([
            'proyecto_id' => $proyecto->id,
            'encargado_id' => null,
            'nombre' => 'Sin dueño',
            'descripcion' => 'Aún sin asignar.',
            'estado' => 'agendado',
            'horas_estimadas' => 2,
        ]);

        $this->actingAs($otroColab);
        $this->put("/tareas/{$tarea->id}/estado", ['estado' => 'en_proceso'])->assertSessionHas('error');
        $this->put("/tareas/{$tarea->id}/estado", ['estado' => 'en_revision', 'horas_reales' => 3])->assertSessionHas('error');
        $this->put("/tareas/{$tareaSinAsignar->id}/estado", ['estado' => 'en_proceso'])->assertSessionHas('error');
        $this->assertEquals('agendado', $tarea->fresh()->estado);
        $this->assertEquals('agendado', $tareaSinAsignar->fresh()->estado);

        $this->actingAs($colaborador);
        $this->get("/proyectos/{$proyecto->id}")
            ->assertOk()
            ->assertDontSee('+ Nueva tarea')
            ->assertDontSee("/tareas/{$tarea->id}/edit");

        $this->get("/tareas/{$tarea->id}/edit")->assertRedirect("/proyectos/{$proyecto->id}")->assertSessionHas('error');
        $this->put("/tareas/{$tarea->id}", [
            'nombre' => 'Nombre hackeado',
            'descripcion' => 'Descripción modificada por colaborador.',
            'estado' => 'en_proceso',
            'horas_estimadas' => 99,
            'encargado_id' => $colaborador->id,
        ])->assertRedirect("/proyectos/{$proyecto->id}")->assertSessionHas('error');
        $this->assertEquals('API REST', $tarea->fresh()->nombre);
        $this->assertEquals('5.00', $tarea->fresh()->horas_estimadas);

        $this->put("/tareas/{$tarea->id}/estado", ['estado' => 'en_proceso'])->assertSessionHas('exito');
        $this->assertEquals('en_proceso', $tarea->fresh()->estado);

        $this->put("/tareas/{$tarea->id}/estado", ['estado' => 'en_revision'])->assertSessionHasErrors(['horas_reales']);
        $this->put("/tareas/{$tarea->id}/estado", [
            'estado' => 'en_revision',
            'horas_reales' => 4.25,
        ])->assertSessionHas('exito');
        $this->assertEquals('en_revision', $tarea->fresh()->estado);
        $this->assertEquals('4.25', $tarea->fresh()->horas_reales);

        $this->put("/tareas/{$tarea->id}/estado", ['estado' => 'agendado'])->assertSessionHas('exito');
        $this->assertEquals('agendado', $tarea->fresh()->estado);
        $this->assertNull($tarea->fresh()->horas_reales);

        $this->put("/tareas/{$tarea->id}/estado", ['estado' => 'finalizado'])->assertSessionHas('error');
        $this->put("/tareas/{$tarea->id}/estado", ['estado' => 'finalizado', 'horas_reales' => 4])->assertSessionHas('error');
        $this->put("/tareas/{$tarea->id}", [
            'nombre' => $tarea->nombre,
            'descripcion' => $tarea->descripcion,
            'estado' => 'finalizado',
            'horas_estimadas' => 5,
            'encargado_id' => $colaborador->id,
        ])->assertSessionHas('error');
        $this->assertEquals('agendado', $tarea->fresh()->estado);

        $this->delete("/tareas/{$tarea->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('tareas', ['id' => $tarea->id]);

        $this->put("/tareas/{$tarea->id}/estado", [
            'estado' => 'en_revision',
            'horas_reales' => 4.5,
        ])->assertSessionHas('exito');

        $this->actingAs($encargado);
        $this->put("/tareas/{$tarea->id}/estado", [
            'estado' => 'finalizado',
        ])->assertSessionHas('exito');
        $this->assertEquals('finalizado', $tarea->fresh()->estado);
        $this->assertEquals('4.50', $tarea->fresh()->horas_reales);

        $this->actingAs($colaborador);
        $this->get("/tareas/{$tarea->id}/edit")->assertRedirect("/proyectos/{$proyecto->id}")->assertSessionHas('error');
        $this->put("/tareas/{$tarea->id}/estado", ['estado' => 'en_revision'])->assertSessionHas('error');
        $this->assertEquals('finalizado', $tarea->fresh()->estado);

        $this->actingAs($encargado);
        $this->put("/tareas/{$tarea->id}/estado", ['estado' => 'en_revision'])->assertSessionHas('exito');
        $this->assertEquals('en_revision', $tarea->fresh()->estado);
        $this->assertEquals('4.50', $tarea->fresh()->horas_reales);
    }

    public function test_11_asignacion_y_autoasignacion_de_tareas(): void
    {
        $encargado = $this->crearUsuario();
        $colab1 = $this->crearUsuario();
        $colab2 = $this->crearUsuario();
        $externo = $this->crearUsuario();
        $admin = $this->crearUsuario(['es_admin' => true]);

        $proyecto = Proyecto::create([
            'nombre' => 'Asignaciones',
            'descripcion' => 'Pruebas de asignación.',
            'estado' => 'en_proceso',
            'encargado_id' => $encargado->id,
        ]);
        $proyecto->colaboradores()->attach([$colab1->id, $colab2->id]);

        $tarea = Tarea::create([
            'proyecto_id' => $proyecto->id,
            'nombre' => 'Configurar servidor',
            'descripcion' => 'Instalar PHP y MySQL.',
            'estado' => 'agendado',
            'horas_estimadas' => 3,
        ]);

        $tareaSinAsignar = Tarea::create([
            'proyecto_id' => $proyecto->id,
            'nombre' => 'Documentación',
            'descripcion' => 'Redactar manual.',
            'estado' => 'agendado',
            'horas_estimadas' => 2,
        ]);

        $this->actingAs($encargado);
        $this->put("/tareas/{$tarea->id}/asignar", ['encargado_id' => $externo->id])->assertSessionHas('error');
        $this->put("/tareas/{$tarea->id}/asignar", ['encargado_id' => $admin->id])->assertSessionHas('error');
        $this->put("/tareas/{$tarea->id}/asignar", ['encargado_id' => $colab2->id])->assertSessionHas('exito');
        $this->assertEquals($colab2->id, $tarea->fresh()->encargado_id);

        $this->actingAs($colab1);
        $this->get("/proyectos/{$proyecto->id}/tareas/create")
            ->assertRedirect("/proyectos/{$proyecto->id}")
            ->assertSessionHas('error');
        $this->post("/proyectos/{$proyecto->id}/tareas", [
            'nombre' => 'Otra tarea',
            'descripcion' => 'Descripción válida.',
            'estado' => 'agendado',
            'horas_estimadas' => 2,
            'encargado_id' => $colab1->id,
        ])->assertRedirect("/proyectos/{$proyecto->id}")->assertSessionHas('error');

        $this->put("/tareas/{$tarea->id}/asignar", ['encargado_id' => $colab2->id])->assertSessionHas('error');
        $this->put("/tareas/{$tarea->id}/asignar", ['encargado_id' => $colab1->id])->assertSessionHas('error');
        $this->assertEquals($colab2->id, $tarea->fresh()->encargado_id);

        $this->put("/tareas/{$tareaSinAsignar->id}/asignar", ['encargado_id' => $colab1->id])->assertSessionHas('exito');
        $this->assertEquals($colab1->id, $tareaSinAsignar->fresh()->encargado_id);
    }

    public function test_12_horas_reales_obligatorias_al_finalizar_y_contraste(): void
    {
        $encargado = $this->crearUsuario();
        $proyecto = Proyecto::create([
            'nombre' => 'Contraste Horas',
            'descripcion' => 'Validar contraste planeado vs real.',
            'estado' => 'en_proceso',
            'encargado_id' => $encargado->id,
        ]);

        $tareaAhorro = Tarea::create([
            'proyecto_id' => $proyecto->id,
            'nombre' => 'Ahorro',
            'descripcion' => 'Termina antes.',
            'estado' => 'en_revision',
            'horas_estimadas' => 5,
        ]);

        $tareaExceso = Tarea::create([
            'proyecto_id' => $proyecto->id,
            'nombre' => 'Exceso',
            'descripcion' => 'Tarda más.',
            'estado' => 'en_revision',
            'horas_estimadas' => 2,
        ]);

        $tareaExacta = Tarea::create([
            'proyecto_id' => $proyecto->id,
            'nombre' => 'Exacta',
            'descripcion' => 'Tiempo exacto.',
            'estado' => 'en_revision',
            'horas_estimadas' => 4,
        ]);

        $this->actingAs($encargado);

        $this->put("/tareas/{$tareaAhorro->id}/estado", ['estado' => 'finalizado'])->assertSessionHasErrors(['horas_reales']);
        $this->put("/tareas/{$tareaAhorro->id}/estado", ['estado' => 'finalizado', 'horas_reales' => 0])->assertSessionHasErrors(['horas_reales']);
        $this->put("/tareas/{$tareaAhorro->id}/estado", ['estado' => 'finalizado', 'horas_reales' => -1])->assertSessionHasErrors(['horas_reales']);

        $this->put("/tareas/{$tareaAhorro->id}/estado", ['estado' => 'finalizado', 'horas_reales' => 3.5])->assertSessionHas('exito');
        $this->put("/tareas/{$tareaExceso->id}/estado", ['estado' => 'finalizado', 'horas_reales' => 4])->assertSessionHas('exito');
        $this->put("/tareas/{$tareaExacta->id}/estado", ['estado' => 'finalizado', 'horas_reales' => 4])->assertSessionHas('exito');

        $this->assertEquals(-1.5, $tareaAhorro->fresh()->diferenciaHoras());
        $this->assertEquals(2.0, $tareaExceso->fresh()->diferenciaHoras());
        $this->assertEquals(0.0, $tareaExacta->fresh()->diferenciaHoras());

        $this->get("/tareas/{$tareaAhorro->id}")->assertOk()->assertSee('Ahorro de 1.50 h');
        $this->get("/tareas/{$tareaExceso->id}")->assertOk()->assertSee('Exceso de +2.00 h');
        $this->get("/tareas/{$tareaExacta->id}")->assertOk()->assertSee('Exacto a lo planeado');
    }

    public function test_13_regla_de_finalizacion_de_proyecto_y_consistencia_de_invariantes(): void
    {
        $encargado = $this->crearUsuario();
        $this->actingAs($encargado);

        $proyecto = Proyecto::create([
            'nombre' => 'Sistema Contable',
            'descripcion' => 'Módulo de pólizas y reportes.',
            'estado' => 'en_proceso',
            'encargado_id' => $encargado->id,
        ]);

        $this->get("/proyectos/{$proyecto->id}")
            ->assertOk()
            ->assertSee('Finalizar proyecto (bloqueado)');
        $this->put("/proyectos/{$proyecto->id}/estado", ['estado' => 'finalizado'])->assertSessionHas('error');
        $this->assertEquals('en_proceso', $proyecto->fresh()->estado);

        $tarea = Tarea::create([
            'proyecto_id' => $proyecto->id,
            'nombre' => 'Pólizas',
            'descripcion' => 'Generar pólizas.',
            'estado' => 'en_revision',
            'horas_estimadas' => 3,
        ]);

        $this->get("/proyectos/{$proyecto->id}")
            ->assertOk()
            ->assertSee('no se puede terminar el proyecto hasta finalizarlas');
        $this->put("/proyectos/{$proyecto->id}/estado", ['estado' => 'finalizado'])->assertSessionHas('error');

        $this->put("/tareas/{$tarea->id}/estado", ['estado' => 'finalizado', 'horas_reales' => 2.5])->assertSessionHas('exito');
        $this->get("/proyectos/{$proyecto->id}")
            ->assertOk()
            ->assertSee('¡Todas las tareas están terminadas!');

        $this->put("/proyectos/{$proyecto->id}/estado", ['estado' => 'finalizado'])->assertSessionHas('exito');
        $this->assertEquals('finalizado', $proyecto->fresh()->estado);

        $this->post("/proyectos/{$proyecto->id}/tareas", [
            'nombre' => 'Nueva tarea',
            'descripcion' => 'Reabre el proyecto.',
            'estado' => 'agendado',
            'horas_estimadas' => 2,
        ])->assertRedirect("/proyectos/{$proyecto->id}");
        $this->assertEquals('en_proceso', $proyecto->fresh()->estado);

        $nuevaTarea = Tarea::where('nombre', 'Nueva tarea')->firstOrFail();
        $this->put("/tareas/{$nuevaTarea->id}/estado", ['estado' => 'finalizado', 'horas_reales' => 2])->assertSessionHas('exito');
        $this->put("/proyectos/{$proyecto->id}/estado", ['estado' => 'finalizado'])->assertSessionHas('exito');
        $this->put("/tareas/{$nuevaTarea->id}/estado", ['estado' => 'en_proceso'])->assertSessionHas('exito');
        $this->assertEquals('en_proceso', $proyecto->fresh()->estado);

        $this->delete("/tareas/{$nuevaTarea->id}")->assertRedirect("/proyectos/{$proyecto->id}");
        $this->put("/proyectos/{$proyecto->id}/estado", ['estado' => 'finalizado'])->assertSessionHas('exito');
        $this->delete("/tareas/{$tarea->id}")->assertRedirect("/proyectos/{$proyecto->id}");
        $this->assertEquals('agendado', $proyecto->fresh()->estado);
    }

    public function test_14_historial_registra_acciones_de_miembros_y_fechas(): void
    {
        $encargado = $this->crearUsuario(['nombre' => 'Ana']);
        $colab = $this->crearUsuario(['nombre' => 'Luis']);

        $this->actingAs($encargado);
        $this->post('/proyectos', [
            'nombre' => 'Proyecto Historial',
            'descripcion' => 'Auditar historial completo.',
            'estado' => 'agendado',
        ])->assertRedirect();

        $proyecto = Proyecto::firstOrFail();

        $this->post("/proyectos/{$proyecto->id}/colaboradores", ['usuario_id' => $colab->id]);
        $this->post("/proyectos/{$proyecto->id}/tareas", [
            'nombre' => 'Maquetado',
            'descripcion' => 'Maquetado inicial.',
            'estado' => 'agendado',
            'horas_estimadas' => 4,
        ]);

        $tarea = Tarea::firstOrFail();

        $this->actingAs($colab);
        $this->put("/tareas/{$tarea->id}/asignar", ['encargado_id' => $colab->id]);
        $this->put("/tareas/{$tarea->id}/estado", ['estado' => 'en_revision', 'horas_reales' => 3]);

        $this->actingAs($encargado);
        $this->put("/tareas/{$tarea->id}/estado", ['estado' => 'finalizado']);

        $this->get("/proyectos/{$proyecto->id}/historial")
            ->assertOk()
            ->assertSee('Proyecto creado')
            ->assertSee('Colaborador agregado')
            ->assertSee('Tarea creada')
            ->assertSee('Autoasignación de tarea')
            ->assertSee('Tarea enviada a revisión')
            ->assertSee('Tarea finalizada')
            ->assertSee('Luis Prueba');
    }

    public function test_15_super_usuario_solo_consulta_incluso_si_es_encargado_de_un_proyecto(): void
    {
        $admin = $this->crearUsuario([
            'nombre' => 'Alan',
            'apellido' => 'Padilla',
            'nombre_usuario' => 'AlanGameplays',
            'es_admin' => true,
        ]);
        $dueno = $this->crearUsuario(['nombre' => 'Otro']);

        $proyectoPropio = Proyecto::create([
            'nombre' => 'SIMAP',
            'descripcion' => 'Proyecto previo del usuario.',
            'estado' => 'agendado',
            'encargado_id' => $admin->id,
        ]);

        $proyectoAjeno = Proyecto::create([
            'nombre' => 'Proyecto Ajeno',
            'descripcion' => 'Proyecto de otro usuario.',
            'estado' => 'en_proceso',
            'encargado_id' => $dueno->id,
        ]);

        $tarea = Tarea::create([
            'proyecto_id' => $proyectoPropio->id,
            'nombre' => 'Modelado',
            'descripcion' => 'Modelado 3D.',
            'estado' => 'agendado',
            'horas_estimadas' => 4,
        ]);

        $this->actingAs($admin);

        $this->get('/admin')->assertOk()->assertSee('SIMAP')->assertSee('Proyecto Ajeno')->assertSee('Modelado');
        $this->get('/proyectos')->assertOk()->assertSee('Todos los proyectos')->assertSee('SIMAP')->assertSee('Proyecto Ajeno');
        $this->get("/proyectos/{$proyectoAjeno->id}")->assertOk()->assertSee('Modo Consulta');
        $this->get("/proyectos/{$proyectoAjeno->id}/historial")->assertOk();
        $this->get("/tareas/{$tarea->id}")->assertOk()->assertSee('Modo Administrador');

        $this->get('/proyectos/create')->assertRedirect('/proyectos')->assertSessionHas('error');
        $this->post('/proyectos', ['nombre' => 'X', 'descripcion' => 'XXXXXX', 'estado' => 'agendado'])->assertSessionHas('error');
        $this->get("/proyectos/{$proyectoPropio->id}/edit")->assertRedirect("/proyectos/{$proyectoPropio->id}")->assertSessionHas('error');
        $this->put("/proyectos/{$proyectoPropio->id}", ['nombre' => 'X', 'descripcion' => 'XXXXXX', 'estado' => 'agendado'])->assertSessionHas('error');
        $this->put("/proyectos/{$proyectoPropio->id}/estado", ['estado' => 'en_proceso'])->assertSessionHas('error');
        $this->delete("/proyectos/{$proyectoPropio->id}")->assertSessionHas('error');
        $this->post("/proyectos/{$proyectoPropio->id}/colaboradores", ['usuario_id' => $dueno->id])->assertSessionHas('error');
        $this->get("/proyectos/{$proyectoPropio->id}/tareas/create")->assertRedirect("/proyectos/{$proyectoPropio->id}")->assertSessionHas('error');
        $this->post("/proyectos/{$proyectoPropio->id}/tareas", ['nombre' => 'T', 'descripcion' => 'DDDDD', 'estado' => 'agendado', 'horas_estimadas' => 2])->assertSessionHas('error');
        $this->get("/tareas/{$tarea->id}/edit")->assertRedirect("/tareas/{$tarea->id}")->assertSessionHas('error');
        $this->put("/tareas/{$tarea->id}/estado", ['estado' => 'en_proceso'])->assertSessionHas('error');
        $this->put("/tareas/{$tarea->id}/asignar", ['encargado_id' => $dueno->id])->assertSessionHas('error');
        $this->delete("/tareas/{$tarea->id}")->assertSessionHas('error');
    }

    public function test_16_super_usuario_restringe_y_reactiva_usuarios_por_infracciones(): void
    {
        $admin = $this->crearUsuario(['nombre' => 'Alan', 'nombre_usuario' => 'alanadmin', 'es_admin' => true]);
        $otroAdmin = $this->crearUsuario(['nombre' => 'OtroAdmin', 'es_admin' => true]);
        $infractor = $this->crearUsuario([
            'nombre' => 'Infractor',
            'correo' => 'infractor@ejemplo.com',
            'nombre_usuario' => 'infractor',
            'contrasena' => Hash::make('clave123'),
        ]);

        $this->actingAs($infractor);
        $this->get('/admin')->assertForbidden();
        $this->put("/admin/usuarios/{$admin->id}/restringir", ['motivo' => 'Intento'])->assertForbidden();

        $this->actingAs($admin);
        $this->put("/admin/usuarios/{$admin->id}/restringir", ['motivo' => 'Motivo válido'])->assertSessionHas('error');
        $this->put("/admin/usuarios/{$otroAdmin->id}/restringir", ['motivo' => 'Motivo válido'])->assertSessionHas('error');
        $this->put("/admin/usuarios/{$infractor->id}/restringir", ['motivo' => 'abc'])->assertSessionHasErrors(['motivo']);

        $this->put("/admin/usuarios/{$infractor->id}/restringir", [
            'motivo' => 'Infracción grave a las normas del equipo.',
        ])->assertSessionHas('exito');

        $infractor->refresh();
        $this->assertTrue($infractor->esta_restringido);

        $this->post('/logout');
        $this->post('/login', [
            'acceso' => 'infractor@ejemplo.com',
            'contrasena' => 'clave123',
        ])->assertSessionHasErrors(['acceso']);
        $this->assertGuest();

        $this->actingAs($infractor);
        $this->get('/proyectos')->assertRedirect('/login');
        $this->assertGuest();

        $this->actingAs($admin);
        $this->put("/admin/usuarios/{$infractor->id}/reactivar")->assertSessionHas('exito');
        $this->assertFalse($infractor->fresh()->esta_restringido);

        $this->post('/logout');
        $this->post('/login', [
            'acceso' => 'infractor',
            'contrasena' => 'clave123',
        ])->assertRedirect('/proyectos');
        $this->assertAuthenticatedAs($infractor);
    }

    public function test_17_todas_las_vistas_blade_renderizan_sin_errores(): void
    {
        $this->get('/login')->assertOk()->assertSee('Iniciar sesión');
        $this->get('/registro')->assertOk()->assertSee('Crear cuenta');

        $encargado = $this->crearUsuario(['nombre' => 'Mario', 'nombre_usuario' => 'mariob']);
        $colaborador = $this->crearUsuario(['nombre' => 'Diana', 'nombre_usuario' => 'dianac']);
        $admin = $this->crearUsuario(['nombre' => 'Alan', 'nombre_usuario' => 'alanadmin2', 'es_admin' => true]);

        $proyecto = Proyecto::create([
            'nombre' => 'Proyecto Vistas',
            'descripcion' => 'Validar que todas las pantallas carguen sin errores.',
            'estado' => 'en_proceso',
            'encargado_id' => $encargado->id,
        ]);
        $proyecto->colaboradores()->attach($colaborador->id);

        $tarea = Tarea::create([
            'proyecto_id' => $proyecto->id,
            'encargado_id' => $colaborador->id,
            'nombre' => 'Revisar pantallas',
            'descripcion' => 'Comprobar formularios y detalles.',
            'estado' => 'en_revision',
            'horas_estimadas' => 2.5,
        ]);

        $this->actingAs($encargado);
        $this->get('/usuarios')->assertOk();
        $this->get("/usuarios/{$encargado->id}")->assertOk();
        $this->get("/usuarios/{$encargado->id}/edit")->assertOk();
        $this->get('/proyectos')->assertOk();
        $this->get('/proyectos/create')->assertOk();
        $this->get("/proyectos/{$proyecto->id}")->assertOk()->assertSee('Revisar pantallas');
        $this->get("/proyectos/{$proyecto->id}/edit")->assertOk();
        $this->get("/proyectos/{$proyecto->id}/historial")->assertOk();
        $this->get("/proyectos/{$proyecto->id}/tareas/create")->assertOk();
        $this->get("/tareas/{$tarea->id}")->assertOk()->assertSee('Revisar pantallas');
        $this->get("/tareas/{$tarea->id}/edit")->assertOk();

        $this->actingAs($admin);
        $this->get('/admin')->assertOk()->assertSee('Panel de Administración')->assertSee('Revisar pantallas');
        $this->get('/proyectos')->assertOk()->assertSee('Todos los proyectos');
        $this->get("/proyectos/{$proyecto->id}")->assertOk()->assertSee('Modo Consulta');
        $this->get('/usuarios')->assertOk();
        $this->get("/usuarios/{$encargado->id}")->assertOk();
    }
}
