<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Modelo para las aulas y laboratorios de la universidad
class Aula extends Model
{
    use HasFactory;

    protected $table = 'aulas';

    protected $fillable = [
        'nombre',
        'capacidad',
        'tipo',
    ];

    // Un aula puede tener muchos horarios asignados en la semana
    public function horarios(): HasMany
    {
        return $this->hasMany(Horario::class);
    }
}
