<?php

namespace App\Http\Controllers;

use App\Models\Estudiante;
use App\Models\FranjaHoraria;
use App\Models\Horario;
use App\Models\Paralelo;
use App\Models\Periodo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Controlador para la vista de solo lectura de profesores y estudiantes
class MiHorarioController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $periodoActual = Periodo::orderByDesc('fecha_inicio')->first();

        $paralelos = collect();
        $horarios = collect();

        if ($periodoActual) {
            if ($user->role === 'profesor') {
                // Buscamos los paralelos donde este profesor da clases
                $paralelos = Paralelo::with(['materia', 'periodo', 'profesor'])
                    ->where('periodo_id', $periodoActual->id)
                    ->whereHas('profesor', function ($query) use ($user) {
                        $query->where('correo', $user->email);
                    })
                    ->get();
            } elseif ($user->role === 'estudiante') {
                // Buscamos al estudiante por su correo y vemos que materias inscribio
                $estudiante = Estudiante::where('correo', $user->email)->first();

                if ($estudiante) {
                    $materiasIds = DB::table('estudiante_materia')
                        ->where('estudiante_id', $estudiante->id)
                        ->where('periodo_id', $periodoActual->id)
                        ->pluck('materia_id');

                    $paralelos = Paralelo::with(['materia', 'periodo', 'profesor'])
                        ->where('periodo_id', $periodoActual->id)
                        ->whereIn('materia_id', $materiasIds)
                        ->get();
                }
            }

            // Si no esta vinculado todavia o es admin mirando, mostramos los del periodo
            if ($paralelos->isEmpty()) {
                $paralelos = Paralelo::with(['materia', 'periodo', 'profesor'])
                    ->where('periodo_id', $periodoActual->id)
                    ->take(5)
                    ->get();
            }

            // Traemos los horarios reales generados por Welsh-Powell para esos paralelos
            $horarios = Horario::with(['paralelo.materia', 'paralelo.profesor', 'aula', 'franja'])
                ->whereIn('paralelo_id', $paralelos->pluck('id'))
                ->get();
        }

        $dias = ['Lunes', 'Martes', 'Miercoles', 'Jueves', 'Viernes'];
        $franjas = FranjaHoraria::orderBy('hora_inicio')->get();
        $horasUnicas = $franjas->map(function ($f) {
            return substr((string) $f->hora_inicio, 0, 5) . ' - ' . substr((string) $f->hora_fin, 0, 5);
        })->unique()->values();

        return view('horarios.mi-horario', compact('user', 'periodoActual', 'paralelos', 'horarios', 'dias', 'horasUnicas'));
    }
}
