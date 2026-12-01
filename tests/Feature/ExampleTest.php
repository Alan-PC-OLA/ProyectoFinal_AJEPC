<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_la_ruta_raiz_redirige_al_login_cuando_no_hay_sesion(): void
    {
        $respuesta = $this->get('/');

        $respuesta->assertRedirect('/login');
    }
}
