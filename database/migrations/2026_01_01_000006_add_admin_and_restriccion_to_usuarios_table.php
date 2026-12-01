<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->boolean('es_admin')->default(false)->after('telefono');
            $table->boolean('esta_restringido')->default(false)->after('es_admin');
            $table->string('motivo_restriccion')->nullable()->after('esta_restringido');
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn(['es_admin', 'esta_restringido', 'motivo_restriccion']);
        });
    }
};
