<?php

namespace App\Http\Controllers;

use App\Models\FranjaHoraria;
use Illuminate\Http\Request;

// Controlador para administrar los bloques de horas disponibles en la semana
class FranjaHorariaController extends Controller
{
    public function index()
    {
        $franjas = FranjaHoraria::orderBy('id')->paginate(15);
        return view('franjas.index', compact('franjas'));
    }

    public function create()
    {
        return view('franjas.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'dia_semana' => ['required', 'in:Lunes,Martes,Miercoles,Jueves,Viernes,Sabado'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
        ], [
            'hora_fin.after' => 'La hora de fin debe ser mayor a la hora de inicio.',
        ]);

        FranjaHoraria::create($validated);

        return redirect()->route('franjas.index')
            ->with('success', 'Franja horaria agregada correctamente.');
    }

    public function destroy(FranjaHoraria $franja)
    {
        $franja->delete();

        return redirect()->route('franjas.index')
            ->with('success', 'Franja horaria eliminada.');
    }
}
