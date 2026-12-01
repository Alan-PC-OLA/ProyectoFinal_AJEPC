<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tareas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->foreignId('encargado_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('nombre', 150);
            $table->text('descripcion');
            $table->enum('estado', ['agendado', 'en_proceso', 'en_revision', 'finalizado'])->default('agendado');
            $table->decimal('horas_estimadas', 6, 2);
            $table->decimal('horas_reales', 6, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tareas');
    }
};
