<?php

namespace App\Services;

use App\Models\Aula;
use App\Models\FranjaHoraria;
use App\Models\Horario;
use App\Models\Paralelo;
use Illuminate\Support\Facades\DB;

// Servicio encargado de armar los horarios de un periodo sin choques
class GeneradorHorarioService
{
    public function generarParaPeriodo(int $periodoId): array
    {
        $paralelos = Paralelo::with(['materia', 'profesor'])
            ->where('periodo_id', $periodoId)
            ->get();

        $franjas = FranjaHoraria::orderBy('id')->get();
        $aulas = Aula::orderBy('capacidad')->get();

        if ($paralelos->isEmpty() || $franjas->isEmpty() || $aulas->isEmpty()) {
            return [
                'asignados' => 0,
                'sin_asignar' => $paralelos->count(),
                'mensaje' => 'Faltan paralelos, franjas o aulas para generar el horario.',
            ];
        }

        // Consultamos que estudiantes estan inscritos en cada materia del periodo
        $alumnosPorMateria = $this->obtenerAlumnosPorMateria($periodoId);

        // 1. Convertimos cada paralelo en bloques de 2 horas (nodos)
        $bloques = $this->crearBloques($paralelos, $alumnosPorMateria);

        // 2. Contamos los choques de cada bloque y ordenamos del mas dificil al mas facil
        $conflictos = $this->detectarConflictos($bloques, $alumnosPorMateria);
        $orden = array_keys($bloques);
        usort($orden, fn ($a, $b) => count($conflictos[$b]) <=> count($conflictos[$a]));

        // 3. Asignamos franja y aula libre a cada bloque sin repetir profesor, alumnos ni aula
        $aulasOcupadas = [];

        foreach ($franjas as $franja) {
            foreach ($orden as $id) {
                if ($bloques[$id]['franja_id'] !== null) {
                    continue;
                }

                // Si algun bloque con el que choca ya tiene esta franja, pasamos al siguiente
                if ($this->vecinoTieneFranja($conflictos[$id], $bloques, $franja->id)) {
                    continue;
                }

                // Buscamos un aula disponible del tipo correcto y con capacidad suficiente
                $aulaId = $this->buscarAulaLibre($aulas, $aulasOcupadas, $franja->id, $bloques[$id]);

                if ($aulaId !== null) {
                    $bloques[$id]['franja_id'] = $franja->id;
                    $bloques[$id]['aula_id'] = $aulaId;
                    $aulasOcupadas[$franja->id][$aulaId] = true;
                }
            }
        }

        // 4. Borramos el horario anterior de este periodo y guardamos el nuevo
        Horario::whereIn('paralelo_id', $paralelos->pluck('id'))->delete();

        $asignados = 0;
        $sinAsignar = 0;

        foreach ($bloques as $bloque) {
            if ($bloque['franja_id'] && $bloque['aula_id']) {
                Horario::create([
                    'paralelo_id' => $bloque['paralelo_id'],
                    'aula_id' => $bloque['aula_id'],
                    'franja_id' => $bloque['franja_id'],
                ]);
                $asignados++;
            } else {
                $sinAsignar++;
            }
        }

        return [
            'asignados' => $asignados,
            'sin_asignar' => $sinAsignar,
            'mensaje' => "Se generaron {$asignados} bloques de horario correctamente.",
        ];
    }

    // Agrupa los ids de estudiantes por cada materia del periodo
    private function obtenerAlumnosPorMateria(int $periodoId): array
    {
        $lista = [];
        $filas = DB::table('estudiante_materia')->where('periodo_id', $periodoId)->get();

        foreach ($filas as $fila) {
            $lista[$fila->materia_id][] = $fila->estudiante_id;
        }

        return $lista;
    }

    // Divide las horas semanales de cada paralelo en bloques de 2 horas
    private function crearBloques($paralelos, array $alumnosPorMateria): array
    {
        $bloques = [];

        foreach ($paralelos as $paralelo) {
            $cantidad = max(1, (int) ceil($paralelo->materia->horas_semanales / 2));
            $inscritos = count($alumnosPorMateria[$paralelo->materia_id] ?? []);

            for ($i = 1; $i <= $cantidad; $i++) {
                $bloques[] = [
                    'paralelo_id' => $paralelo->id,
                    'materia_id' => $paralelo->materia_id,
                    'profesor_id' => $paralelo->profesor_id,
                    'tipo_aula' => $paralelo->materia->tipo_aula,
                    'capacidad' => $inscritos,
                    'franja_id' => null,
                    'aula_id' => null,
                ];
            }
        }

        return $bloques;
    }

    // Revisa que pares de bloques no pueden ir a la misma hora
    private function detectarConflictos(array $bloques, array $alumnosPorMateria): array
    {
        $total = count($bloques);
        $conflictos = array_fill(0, $total, []);

        for ($i = 0; $i < $total; $i++) {
            for ($j = $i + 1; $j < $total; $j++) {
                $mismoParalelo = $bloques[$i]['paralelo_id'] === $bloques[$j]['paralelo_id'];
                $mismoProfesor = $bloques[$i]['profesor_id'] === $bloques[$j]['profesor_id'];

                // Si son materias distintas, revisamos si comparten estudiantes
                $compartenAlumnos = false;
                if ($bloques[$i]['materia_id'] !== $bloques[$j]['materia_id']) {
                    $alumnosA = $alumnosPorMateria[$bloques[$i]['materia_id']] ?? [];
                    $alumnosB = $alumnosPorMateria[$bloques[$j]['materia_id']] ?? [];
                    $compartenAlumnos = !empty(array_intersect($alumnosA, $alumnosB));
                }

                if ($mismoParalelo || $mismoProfesor || $compartenAlumnos) {
                    $conflictos[$i][] = $j;
                    $conflictos[$j][] = $i;
                }
            }
        }

        return $conflictos;
    }

    // Comprueba si algun bloque vecino ya esta usando esta franja horaria
    private function vecinoTieneFranja(array $vecinos, array $bloques, int $franjaId): bool
    {
        foreach ($vecinos as $vecinoId) {
            if ($bloques[$vecinoId]['franja_id'] === $franjaId) {
                return true;
            }
        }
        return false;
    }

    // Busca la primera aula libre que cumpla con el tipo y la capacidad
    private function buscarAulaLibre($aulas, array $ocupadas, int $franjaId, array $bloque): ?int
    {
        foreach ($aulas as $aula) {
            $estaOcupada = isset($ocupadas[$franjaId][$aula->id]);
            $tipoCorrecto = $aula->tipo === $bloque['tipo_aula'];
            $alcanza = $aula->capacidad >= $bloque['capacidad'];

            if (!$estaOcupada && $tipoCorrecto && $alcanza) {
                return $aula->id;
            }
        }
        return null;
    }
}
