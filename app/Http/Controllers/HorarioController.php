<?php

namespace App\Http\Controllers;

use App\Models\FranjaHoraria;
use App\Models\Horario;
use App\Models\Periodo;
use App\Services\GeneradorHorarioService;
use Illuminate\Http\Request;

// Controlador principal del Core para generar y ver los horarios
class HorarioController extends Controller
{
    public function index(Request $request)
    {
        $periodos = Periodo::orderByDesc('fecha_inicio')->get();
        $periodoId = $request->query('periodo_id', $periodos->first()?->id);

        $horarios = collect();
        if ($periodoId) {
            $horarios = Horario::with(['paralelo.materia', 'paralelo.profesor', 'aula', 'franja'])
                ->whereHas('paralelo', function ($q) use ($periodoId) {
                    $q->where('periodo_id', $periodoId);
                })
                ->get();
        }

        // Agrupamos por hora de inicio y dia para pintar la tabla semanal facil en Blade
        $dias = ['Lunes', 'Martes', 'Miercoles', 'Jueves', 'Viernes'];
        $franjas = FranjaHoraria::orderBy('hora_inicio')->get();
        $horasUnicas = $franjas->map(function ($f) {
            return substr((string) $f->hora_inicio, 0, 5) . ' - ' . substr((string) $f->hora_fin, 0, 5);
        })->unique()->values();

        return view('horarios.index', compact('periodos', 'periodoId', 'horarios', 'dias', 'horasUnicas'));
    }

    // Ejecuta el algoritmo Welsh-Powell para el periodo seleccionado
    public function generar(Request $request, GeneradorHorarioService $generador)
    {
        $validated = $request->validate([
            'periodo_id' => ['required', 'exists:periodos,id'],
        ]);

        $resultado = $generador->generarParaPeriodo((int) $validated['periodo_id']);

        if ($resultado['sin_asignar'] > 0) {
            return redirect()->route('horarios.index', ['periodo_id' => $validated['periodo_id']])
                ->with('warning', "{$resultado['mensaje']} Quedaron {$resultado['sin_asignar']} bloques sin espacio disponible.");
        }

        return redirect()->route('horarios.index', ['periodo_id' => $validated['periodo_id']])
            ->with('success', $resultado['mensaje']);
    }

    // Borra los horarios generados de un periodo
    public function limpiar(Request $request)
    {
        $validated = $request->validate([
            'periodo_id' => ['required', 'exists:periodos,id'],
        ]);

        Horario::whereHas('paralelo', function ($q) use ($validated) {
            $q->where('periodo_id', $validated['periodo_id']);
        })->delete();

        return redirect()->route('horarios.index', ['periodo_id' => $validated['periodo_id']])
            ->with('success', 'Se limpiaron los horarios del período seleccionado.');
    }
}
