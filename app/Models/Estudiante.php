<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// Modelo para guardar los datos de los estudiantes
class Estudiante extends Model
{
    use HasFactory;

    protected $table = 'estudiantes';

    protected $fillable = [
        'cedula',
        'nombre',
        'apellido',
        'correo',
    ];

    // Materias que el estudiante tiene inscritas junto con el periodo
    public function materias(): BelongsToMany
    {
        return $this->belongsToMany(Materia::class, 'estudiante_materia')
                    ->withPivot('periodo_id')
                    ->withTimestamps();
    }

    // Junta el apellido y el nombre para mostrarlo facil en las tablas
    public function getNombreCompletoAttribute(): string
    {
        return "{$this->apellido} {$this->nombre}";
    }
}
