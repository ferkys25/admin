<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Modelo para las franjas horarias (dia y hora de clase)
class FranjaHoraria extends Model
{
    use HasFactory;

    protected $table = 'franjas_horarias';

    protected $fillable = [
        'dia_semana',
        'hora_inicio',
        'hora_fin',
    ];

    // Horarios que usan esta franja de tiempo
    public function horarios(): HasMany
    {
        return $this->hasMany(Horario::class, 'franja_id');
    }

    // Muestra el dia y la hora en un formato corto, ej: Lunes 07:00 - 09:00
    public function getEtiquetaAttribute(): string
    {
        $inicio = substr((string) $this->hora_inicio, 0, 5);
        $fin = substr((string) $this->hora_fin, 0, 5);
        return "{$this->dia_semana} {$inicio} - {$fin}";
    }
}
