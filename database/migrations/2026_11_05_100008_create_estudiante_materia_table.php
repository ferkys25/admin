<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabla intermedia para saber que materias cursa cada estudiante en un periodo
        Schema::create('estudiante_materia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->onDelete('cascade');
            $table->foreignId('materia_id')->constrained('materias')->onDelete('cascade');
            $table->foreignId('periodo_id')->constrained('periodos')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['estudiante_id', 'materia_id', 'periodo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estudiante_materia');
    }
};
