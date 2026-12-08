<?php

namespace App\Http\Controllers;

use App\Models\FranjaHoraria;
use App\Models\Horario;
use App\Models\Periodo;
use App\Services\GeneradorHorarioService;
use Illuminate\Http\Request;

// Controlador que maneja la pantalla de Horarios del administrador
class HorarioController extends Controller
{
    // Muestra la pantalla con la tabla semanal de horarios
    public function index(Request $request)
    {
        // Traemos todos los periodos para el select de arriba
        $periodos = Periodo::orderByDesc('fecha_inicio')->get();
        // Si eligio un periodo en la URL lo usamos, si no agarramos el primero
        $periodoId = $request->query('periodo_id', $periodos->first()?->id);

        // Buscamos los horarios guardados de ese periodo junto con su materia, profesor, aula y hora
        $horarios = collect();
        if ($periodoId) {
            $horarios = Horario::with(['paralelo.materia', 'paralelo.profesor', 'aula', 'franja'])
                ->whereHas('paralelo', function ($q) use ($periodoId) {
                    $q->where('periodo_id', $periodoId);
                })
                ->get();
        }

        // Lista de dias que salen como columnas en la tabla
        // Si quiero agregar Sabado a la tabla, solo escribo 'Sabado' aqui al final
        $dias = ['Lunes', 'Martes', 'Miercoles', 'Jueves', 'Viernes'];

        // Sacamos las horas sin repetir para armar las filas de la tabla (ej: 07:00 - 09:00)
        $franjas = FranjaHoraria::orderBy('hora_inicio')->get();
        $horasUnicas = $franjas->map(function ($f) {
            return substr((string) $f->hora_inicio, 0, 5) . ' - ' . substr((string) $f->hora_fin, 0, 5);
        })->unique()->values();

        // Mandamos todo a la vista resources/views/horarios/index.blade.php
        return view('horarios.index', compact('periodos', 'periodoId', 'horarios', 'dias', 'horasUnicas'));
    }

    // Se ejecuta cuando presionan el boton Generar Horario
    public function generar(Request $request, GeneradorHorarioService $generador)
    {
        // Verificamos que si hayan enviado un periodo valido
        $validated = $request->validate([
            'periodo_id' => ['required', 'exists:periodos,id'],
        ]);

        // Llamamos al servicio del Core para que haga los calculos y guarde en la base
        $resultado = $generador->generarParaPeriodo((int) $validated['periodo_id']);

        // Si quedaron bloques sin poder ubicarse, mostramos alerta amarilla
        if ($resultado['sin_asignar'] > 0) {
            return redirect()->route('horarios.index', ['periodo_id' => $validated['periodo_id']])
                ->with('warning', "{$resultado['mensaje']} Quedaron {$resultado['sin_asignar']} bloques sin espacio disponible.");
        }

        // Si todo salio bien mostramos alerta verde
        return redirect()->route('horarios.index', ['periodo_id' => $validated['periodo_id']])
            ->with('success', $resultado['mensaje']);
    }

    // Se ejecuta cuando presionan el boton Limpiar
    public function limpiar(Request $request)
    {
        $validated = $request->validate([
            'periodo_id' => ['required', 'exists:periodos,id'],
        ]);

        // Borra unicamente los horarios del periodo seleccionado
        Horario::whereHas('paralelo', function ($q) use ($validated) {
            $q->where('periodo_id', $validated['periodo_id']);
        })->delete();

        return redirect()->route('horarios.index', ['periodo_id' => $validated['periodo_id']])
            ->with('success', 'Se limpiaron los horarios del período seleccionado.');
    }
}
