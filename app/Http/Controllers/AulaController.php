<?php

namespace App\Http\Controllers;

use App\Models\Aula;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Controlador para administrar las aulas y laboratorios
class AulaController extends Controller
{
    public function index()
    {
        $aulas = Aula::orderBy('nombre')->paginate(10);
        return view('aulas.index', compact('aulas'));
    }

    public function create()
    {
        return view('aulas.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:80', 'unique:aulas,nombre'],
            'capacidad' => ['required', 'integer', 'min:5', 'max:200'],
            'tipo' => ['required', 'in:teorica,laboratorio'],
        ], [
            'nombre.required' => 'El nombre del aula es obligatorio.',
            'nombre.unique' => 'Ya existe un aula con ese nombre.',
            'capacidad.required' => 'La capacidad es obligatoria.',
            'tipo.required' => 'Debe elegir el tipo de aula.',
        ]);

        Aula::create($validated);

        return redirect()->route('aulas.index')
            ->with('success', 'Aula registrada correctamente.');
    }

    public function edit(Aula $aula)
    {
        return view('aulas.edit', compact('aula'));
    }

    public function update(Request $request, Aula $aula)
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:80', Rule::unique('aulas', 'nombre')->ignore($aula->id)],
            'capacidad' => ['required', 'integer', 'min:5', 'max:200'],
            'tipo' => ['required', 'in:teorica,laboratorio'],
        ]);

        $aula->update($validated);

        return redirect()->route('aulas.index')
            ->with('success', 'Aula actualizada correctamente.');
    }

    public function destroy(Aula $aula)
    {
        $aula->delete();

        return redirect()->route('aulas.index')
            ->with('success', 'Aula eliminada del sistema.');
    }
}
