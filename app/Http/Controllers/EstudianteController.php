<?php

namespace App\Http\Controllers;

use App\Models\Estudiante;
use App\Models\Materia;
use App\Models\Periodo;
use App\Rules\CedulaEcuatoriana;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Controlador para gestionar estudiantes y las materias que cursan
class EstudianteController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $estudiantes = Estudiante::with('materias')
            ->when($search, function ($query, $search) {
                $query->where('nombre', 'like', "%{$search}%")
                      ->orWhere('apellido', 'like', "%{$search}%")
                      ->orWhere('cedula', 'like', "%{$search}%")
                      ->orWhere('correo', 'like', "%{$search}%");
            })
            ->orderBy('apellido')
            ->paginate(10)
            ->withQueryString();

        return view('estudiantes.index', compact('estudiantes', 'search'));
    }

    public function create()
    {
        $materias = Materia::orderBy('nombre')->get();
        $periodos = Periodo::orderByDesc('fecha_inicio')->get();
        return view('estudiantes.create', compact('materias', 'periodos'));
    }

    public function store(Request $request)
    {
        // Validamos la cedula con la misma regla de modulo 10 en el servidor
        $validated = $request->validate([
            'cedula' => ['required', 'string', 'size:10', 'unique:estudiantes,cedula', new CedulaEcuatoriana()],
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'correo' => ['required', 'email', 'max:150', 'unique:estudiantes,correo'],
            'periodo_id' => ['nullable', 'exists:periodos,id'],
            'materias' => ['nullable', 'array'],
            'materias.*' => ['exists:materias,id'],
        ], [
            'cedula.unique' => 'Esta cédula ya está registrada en estudiantes.',
            'correo.unique' => 'Este correo ya está registrado.',
        ]);

        $estudiante = Estudiante::create([
            'cedula' => $validated['cedula'],
            'nombre' => $validated['nombre'],
            'apellido' => $validated['apellido'],
            'correo' => $validated['correo'],
        ]);

        // Si marco materias y un periodo, las guardamos en estudiante_materia
        if (!empty($validated['periodo_id']) && !empty($validated['materias'])) {
            foreach ($validated['materias'] as $materiaId) {
                DB::table('estudiante_materia')->insertOrIgnore([
                    'estudiante_id' => $estudiante->id,
                    'materia_id' => $materiaId,
                    'periodo_id' => $validated['periodo_id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return redirect()->route('estudiantes.index')
            ->with('success', "Estudiante {$estudiante->nombre_completo} registrado.");
    }

    public function edit(Estudiante $estudiante)
    {
        $materias = Materia::orderBy('nombre')->get();
        $periodos = Periodo::orderByDesc('fecha_inicio')->get();
        $periodoActual = $periodos->first();

        $materiasInscritas = [];
        if ($periodoActual) {
            $materiasInscritas = DB::table('estudiante_materia')
                ->where('estudiante_id', $estudiante->id)
                ->where('periodo_id', $periodoActual->id)
                ->pluck('materia_id')
                ->toArray();
        }

        return view('estudiantes.edit', compact('estudiante', 'materias', 'periodos', 'periodoActual', 'materiasInscritas'));
    }

    public function update(Request $request, Estudiante $estudiante)
    {
        $validated = $request->validate([
            'cedula' => ['required', 'string', 'size:10', Rule::unique('estudiantes', 'cedula')->ignore($estudiante->id), new CedulaEcuatoriana()],
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'correo' => ['required', 'email', 'max:150', Rule::unique('estudiantes', 'correo')->ignore($estudiante->id)],
            'periodo_id' => ['nullable', 'exists:periodos,id'],
            'materias' => ['nullable', 'array'],
            'materias.*' => ['exists:materias,id'],
        ]);

        $estudiante->update([
            'cedula' => $validated['cedula'],
            'nombre' => $validated['nombre'],
            'apellido' => $validated['apellido'],
            'correo' => $validated['correo'],
        ]);

        if (!empty($validated['periodo_id'])) {
            DB::table('estudiante_materia')
                ->where('estudiante_id', $estudiante->id)
                ->where('periodo_id', $validated['periodo_id'])
                ->delete();

            foreach ($validated['materias'] ?? [] as $materiaId) {
                DB::table('estudiante_materia')->insert([
                    'estudiante_id' => $estudiante->id,
                    'materia_id' => $materiaId,
                    'periodo_id' => $validated['periodo_id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return redirect()->route('estudiantes.index')
            ->with('success', "Datos de {$estudiante->nombre_completo} actualizados.");
    }

    public function destroy(Estudiante $estudiante)
    {
        $estudiante->delete();

        return redirect()->route('estudiantes.index')
            ->with('success', 'Estudiante eliminado.');
    }
}
