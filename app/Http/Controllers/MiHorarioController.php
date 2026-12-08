<?php

namespace App\Http\Controllers;

use App\Models\Estudiante;
use App\Models\FranjaHoraria;
use App\Models\Horario;
use App\Models\Paralelo;
use App\Models\Periodo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Controlador de la pantalla Mi Horario que ven los profesores y estudiantes
class MiHorarioController extends Controller
{
    public function index()
    {
        // Obtenemos el usuario que inicio sesion y el periodo mas reciente
        $user = Auth::user();
        $periodoActual = Periodo::orderByDesc('fecha_inicio')->first();

        $paralelos = collect();
        $horarios = collect();

        if ($periodoActual) {
            // Si quien entro es profesor, buscamos los paralelos donde el da clases (comparando el correo)
            if ($user->role === 'profesor') {
                $paralelos = Paralelo::with(['materia', 'periodo', 'profesor'])
                    ->where('periodo_id', $periodoActual->id)
                    ->whereHas('profesor', function ($query) use ($user) {
                        $query->where('correo', $user->email);
                    })
                    ->get();
            } elseif ($user->role === 'estudiante') {
                // Si quien entro es estudiante, lo buscamos por su correo en la tabla estudiantes
                $estudiante = Estudiante::where('correo', $user->email)->first();

                // Si existe, vemos que materias inscribio en estudiante_materia y traemos esos paralelos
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

            // Si no tiene materias vinculadas todavia (o si el admin entro a mirar), mostramos algunos del periodo
            if ($paralelos->isEmpty()) {
                $paralelos = Paralelo::with(['materia', 'periodo', 'profesor'])
                    ->where('periodo_id', $periodoActual->id)
                    ->take(5)
                    ->get();
            }

            // Buscamos en la tabla horarios los bloques generados para esos paralelos
            $horarios = Horario::with(['paralelo.materia', 'paralelo.profesor', 'aula', 'franja'])
                ->whereIn('paralelo_id', $paralelos->pluck('id'))
                ->get();
        }

        // Dias y horas para armar la cuadricula semanal igual que en la vista del admin
        // Si quiero agregar Sabado aqui tambien, lo agrego a este arreglo
        $dias = ['Lunes', 'Martes', 'Miercoles', 'Jueves', 'Viernes'];
        $franjas = FranjaHoraria::orderBy('hora_inicio')->get();
        $horasUnicas = $franjas->map(function ($f) {
            return substr((string) $f->hora_inicio, 0, 5) . ' - ' . substr((string) $f->hora_fin, 0, 5);
        })->unique()->values();

        return view('horarios.mi-horario', compact('user', 'periodoActual', 'paralelos', 'horarios', 'dias', 'horasUnicas'));
    }
}
