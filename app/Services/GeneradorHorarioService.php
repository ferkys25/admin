<?php

namespace App\Services;

use App\Models\Aula;
use App\Models\FranjaHoraria;
use App\Models\Horario;
use App\Models\Paralelo;
use Illuminate\Support\Facades\DB;

// Servicio que genera los horarios automaticamente usando el algoritmo Welsh-Powell
class GeneradorHorarioService
{
    public function generarParaPeriodo(int $periodoId): array
    {
        // Traemos los paralelos del periodo con su materia y profesor
        $paralelos = Paralelo::with(['materia', 'profesor'])
            ->where('periodo_id', $periodoId)
            ->get();

        $franjas = FranjaHoraria::orderBy('id')->get();
        $aulas = Aula::orderBy('capacidad')->get();

        // Si falta informacion basica devolvemos el resumen vacio
        if ($paralelos->isEmpty() || $franjas->isEmpty() || $aulas->isEmpty()) {
            return [
                'asignados' => 0,
                'sin_asignar' => $paralelos->count(),
                'total_bloques' => $paralelos->count(),
                'mensaje' => 'Faltan paralelos, franjas horarias o aulas para poder generar.',
            ];
        }

        // Buscamos que alumnos cursan cada materia en este periodo para evitar choques
        $inscripciones = DB::table('estudiante_materia')
            ->where('periodo_id', $periodoId)
            ->get();

        $alumnosPorMateria = [];
        foreach ($inscripciones as $fila) {
            $alumnosPorMateria[$fila->materia_id][] = $fila->estudiante_id;
        }

        // Paso 1: Creamos los nodos del grafo
        // Cada bloque de 2 horas de un paralelo es un nodo que necesita aula y horario
        $nodos = [];
        $indice = 0;
        foreach ($paralelos as $paralelo) {
            $horas = (int) ($paralelo->materia->horas_semanales ?? 2);
            $cantidadBloques = max(1, (int) ceil($horas / 2));
            $inscritos = count($alumnosPorMateria[$paralelo->materia_id] ?? []);

            for ($b = 1; $b <= $cantidadBloques; $b++) {
                $nodos[$indice] = [
                    'id' => $indice,
                    'paralelo_id' => $paralelo->id,
                    'materia_id' => $paralelo->materia_id,
                    'profesor_id' => $paralelo->profesor_id,
                    'tipo_aula' => $paralelo->materia->tipo_aula,
                    'capacidad_requerida' => $inscritos,
                    'franja_id' => null,
                    'aula_id' => null,
                ];
                $indice++;
            }
        }

        // Paso 2: Armamos las aristas (conflictos entre dos nodos)
        // Dos clases chocan si son del mismo paralelo, mismo profesor o comparten estudiantes
        $conflictos = [];
        $totalNodos = count($nodos);
        for ($i = 0; $i < $totalNodos; $i++) {
            $conflictos[$i] = [];
        }

        for ($i = 0; $i < $totalNodos; $i++) {
            for ($j = $i + 1; $j < $totalNodos; $j++) {
                $hayChoque = false;

                // Choque 1: son bloques del mismo paralelo
                if ($nodos[$i]['paralelo_id'] === $nodos[$j]['paralelo_id']) {
                    $hayChoque = true;
                }

                // Choque 2: tienen el mismo profesor asignado
                if ($nodos[$i]['profesor_id'] === $nodos[$j]['profesor_id']) {
                    $hayChoque = true;
                }

                // Choque 3: materias distintas que comparten al menos un estudiante
                if (!$hayChoque && $nodos[$i]['materia_id'] !== $nodos[$j]['materia_id']) {
                    $alumnosA = $alumnosPorMateria[$nodos[$i]['materia_id']] ?? [];
                    $alumnosB = $alumnosPorMateria[$nodos[$j]['materia_id']] ?? [];
                    if (!empty(array_intersect($alumnosA, $alumnosB))) {
                        $hayChoque = true;
                    }
                }

                if ($hayChoque) {
                    $conflictos[$i][] = $j;
                    $conflictos[$j][] = $i;
                }
            }
        }

        // Paso 3: Ordenamos los nodos de mayor a menor numero de conflictos (Welsh-Powell)
        $ordenNodos = array_keys($nodos);
        usort($ordenNodos, function ($a, $b) use ($conflictos) {
            return count($conflictos[$b]) <=> count($conflictos[$a]);
        });

        // Llevamos el control de que aulas ya estan ocupadas en cada franja horaria
        $aulasOcupadas = [];

        // Paso 4: Recorremos las franjas (colores) y asignamos a los nodos sin conflicto
        foreach ($franjas as $franja) {
            foreach ($ordenNodos as $nodoId) {
                // Si este bloque ya tiene horario seguimos con el siguiente
                if ($nodos[$nodoId]['franja_id'] !== null) {
                    continue;
                }

                // Revisamos si algun nodo vecino (con conflicto) ya usa esta franja
                $vecinoUsaFranja = false;
                foreach ($conflictos[$nodoId] as $vecinoId) {
                    if ($nodos[$vecinoId]['franja_id'] === $franja->id) {
                        $vecinoUsaFranja = true;
                        break;
                    }
                }

                if ($vecinoUsaFranja) {
                    continue;
                }

                // Buscamos un aula libre que cumpla el tipo (teorica o laboratorio) y capacidad
                $aulaElegida = null;
                foreach ($aulas as $aula) {
                    $ocupada = isset($aulasOcupadas[$franja->id][$aula->id]);
                    $mismoTipo = $aula->tipo === $nodos[$nodoId]['tipo_aula'];
                    $alcanzaCapacidad = $aula->capacidad >= $nodos[$nodoId]['capacidad_requerida'];

                    if (!$ocupada && $mismoTipo && $alcanzaCapacidad) {
                        $aulaElegida = $aula->id;
                        break;
                    }
                }

                // Si encontramos aula libre guardamos la asignacion para este bloque
                if ($aulaElegida !== null) {
                    $nodos[$nodoId]['franja_id'] = $franja->id;
                    $nodos[$nodoId]['aula_id'] = $aulaElegida;
                    $aulasOcupadas[$franja->id][$aulaElegida] = true;
                }
            }
        }

        // Paso 5: Borramos los horarios viejos de este periodo y guardamos los nuevos
        $paraleloIds = $paralelos->pluck('id')->toArray();
        Horario::whereIn('paralelo_id', $paraleloIds)->delete();

        $asignados = 0;
        $sinAsignar = 0;

        foreach ($nodos as $nodo) {
            if ($nodo['franja_id'] !== null && $nodo['aula_id'] !== null) {
                Horario::create([
                    'paralelo_id' => $nodo['paralelo_id'],
                    'aula_id' => $nodo['aula_id'],
                    'franja_id' => $nodo['franja_id'],
                ]);
                $asignados++;
            } else {
                $sinAsignar++;
            }
        }

        return [
            'asignados' => $asignados,
            'sin_asignar' => $sinAsignar,
            'total_bloques' => $totalNodos,
            'mensaje' => "Se generaron {$asignados} bloques de clase sin choques.",
        ];
    }
}
