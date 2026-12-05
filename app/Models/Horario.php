<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Modelo de la tabla horarios que une un paralelo con su aula y su hora
class Horario extends Model
{
    use HasFactory;

    protected $table = 'horarios';

    protected $fillable = [
        'paralelo_id',
        'aula_id',
        'franja_id',
    ];

    // Paralelo al que pertenece esta clase
    public function paralelo(): BelongsTo
    {
        return $this->belongsTo(Paralelo::class);
    }

    // Aula donde se dicta la clase
    public function aula(): BelongsTo
    {
        return $this->belongsTo(Aula::class);
    }

    // Franja horaria asignada
    public function franja(): BelongsTo
    {
        return $this->belongsTo(FranjaHoraria::class, 'franja_id');
    }
}
