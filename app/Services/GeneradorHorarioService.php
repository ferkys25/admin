<?php

namespace App\Services;

use App\Models\Aula;
use App\Models\FranjaHoraria;
use App\Models\Horario;
use App\Models\Paralelo;
use Illuminate\Support\Facades\DB;

// Este archivo es el corazon del sistema (el Core)
// Aqui se lee todo de la base de datos y se arma el horario sin choques
class GeneradorHorarioService
{
    // Funcion principal que recibe el id del periodo que queremos generar
    public function generarParaPeriodo(int $periodoId): array
    {
        // Sacamos todos los paralelos de ese periodo junto con su materia y su profesor
        $paralelos = Paralelo::with(['materia', 'profesor'])
            ->where('periodo_id', $periodoId)
            ->get();

        // Sacamos todas las horas disponibles (si quiero quitar un dia como Viernes, filtro aqui con where)
        $franjas = FranjaHoraria::orderBy('id')->get();

        // Sacamos las aulas ordenadas de la mas pequena a la mas grande
        // Si quiero que primero asigne las aulas mas grandes, cambio orderBy por orderByDesc
        $aulas = Aula::orderBy('capacidad')->get();

        // Si falta alguno de estos 3 datos no podemos armar ningun horario y avisamos
        if ($paralelos->isEmpty() || $franjas->isEmpty() || $aulas->isEmpty()) {
            return [
                'asignados' => 0,
                'sin_asignar' => $paralelos->count(),
                'mensaje' => 'Faltan paralelos, franjas o aulas para generar el horario.',
            ];
        }

        // Buscamos que materias inscribio cada alumno en este periodo para que no le choquen
        $alumnosPorMateria = $this->obtenerAlumnosPorMateria($periodoId);

        // Paso 1: Partimos cada paralelo en bloques de clases (nodos del grafo)
        $bloques = $this->crearBloques($paralelos, $alumnosPorMateria);

        // Paso 2: Revisamos que bloques chocan entre si (aristas del grafo)
        $conflictos = $this->detectarConflictos($bloques, $alumnosPorMateria);

        // Guardamos los numeros de posicion de los bloques (0, 1, 2, 3...)
        $orden = array_keys($bloques);

        // Ordenamos poniendo primero los bloques que tienen mas choques (asi funciona Welsh-Powell)
        // Si quiero cambiar el orden para que no ordene por choques, quitaria este usort
        usort($orden, fn ($a, $b) => count($conflictos[$b]) <=> count($conflictos[$a]));

        // Aqui iremos anotando que aulas ya estan ocupadas en cada hora para no meter dos clases juntas
        $aulasOcupadas = [];

        // Paso 3: Vamos hora por hora (franja por franja) tratando de ubicar cada bloque
        foreach ($franjas as $franja) {
            foreach ($orden as $id) {
                // Si este bloque ya consiguio horario antes, lo saltamos
                if ($bloques[$id]['franja_id'] !== null) {
                    continue;
                }

                // Si otro bloque con el que choca ya esta en esta hora, lo saltamos
                if ($this->vecinoTieneFranja($conflictos[$id], $bloques, $franja->id)) {
                    continue;
                }

                // Buscamos un aula libre que sirva para este bloque
                $aulaId = $this->buscarAulaLibre($aulas, $aulasOcupadas, $franja->id, $bloques[$id]);

                // Si encontramos un aula libre, le asignamos esta hora y esta aula al bloque
                if ($aulaId !== null) {
                    $bloques[$id]['franja_id'] = $franja->id;
                    $bloques[$id]['aula_id'] = $aulaId;
                    // Marcamos el aula como ocupada en esta franja para que nadie mas la use
                    $aulasOcupadas[$franja->id][$aulaId] = true;
                }
            }
        }

        // Paso 4: Borramos el horario viejo de este periodo para no duplicar datos
        Horario::whereIn('paralelo_id', $paralelos->pluck('id'))->delete();

        $asignados = 0;
        $sinAsignar = 0;

        // Recorremos todos los bloques y los que si consiguieron hora y aula se guardan en la tabla horarios
        foreach ($bloques as $bloque) {
            if ($bloque['franja_id'] && $bloque['aula_id']) {
                Horario::create([
                    'paralelo_id' => $bloque['paralelo_id'],
                    'aula_id' => $bloque['aula_id'],
                    'franja_id' => $bloque['franja_id'],
                ]);
                $asignados++;
            } else {
                // Si no alcanzo espacio en ninguna franja o aula, lo contamos como sin asignar
                $sinAsignar++;
            }
        }

        // Devolvemos el resumen para mostrarlo en la alerta verde o amarilla de la pantalla
        return [
            'asignados' => $asignados,
            'sin_asignar' => $sinAsignar,
            'mensaje' => "Se generaron {$asignados} bloques de horario correctamente.",
        ];
    }

    // Lee la tabla estudiante_materia y agrupa los alumnos dentro de cada materia
    private function obtenerAlumnosPorMateria(int $periodoId): array
    {
        $lista = [];
        $filas = DB::table('estudiante_materia')->where('periodo_id', $periodoId)->get();

        foreach ($filas as $fila) {
            // Metemos el id del estudiante en la lista de esa materia
            $lista[$fila->materia_id][] = $fila->estudiante_id;
        }

        return $lista;
    }

    // Convierte cada paralelo en bloques de 2 horas
    private function crearBloques($paralelos, array $alumnosPorMateria): array
    {
        $bloques = [];

        foreach ($paralelos as $paralelo) {
            // Dividimos las horas semanales para 2 y redondeamos hacia arriba
            // Si quiero que las clases sean de 1 hora en vez de 2, quito el "/ 2"
            $cantidad = max(1, (int) ceil($paralelo->materia->horas_semanales / 2));

            // Contamos cuantos alumnos estan inscritos en esa materia
            $inscritos = count($alumnosPorMateria[$paralelo->materia_id] ?? []);

            // Creamos tantos bloques como haya salido en $cantidad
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

    // Compara todos los bloques entre si para saber cuales no pueden ir a la misma hora
    private function detectarConflictos(array $bloques, array $alumnosPorMateria): array
    {
        $total = count($bloques);
        // Preparamos una lista vacia de choques para cada bloque
        $conflictos = array_fill(0, $total, []);

        for ($i = 0; $i < $total; $i++) {
            for ($j = $i + 1; $j < $total; $j++) {
                // Choque 1: son dos sesiones del mismo paralelo
                $mismoParalelo = $bloques[$i]['paralelo_id'] === $bloques[$j]['paralelo_id'];

                // Choque 2: tienen al mismo profesor (no puede estar en dos lados a la vez)
                $mismoProfesor = $bloques[$i]['profesor_id'] === $bloques[$j]['profesor_id'];

                // Choque 3: son materias distintas pero tienen al menos un alumno en comun
                $compartenAlumnos = false;
                if ($bloques[$i]['materia_id'] !== $bloques[$j]['materia_id']) {
                    $alumnosA = $alumnosPorMateria[$bloques[$i]['materia_id']] ?? [];
                    $alumnosB = $alumnosPorMateria[$bloques[$j]['materia_id']] ?? [];
                    // array_intersect busca si hay algun alumno repetido en las dos listas
                    $compartenAlumnos = !empty(array_intersect($alumnosA, $alumnosB));
                }

                // Si quiero quitar alguna regla de choque (por ejemplo permitir choque de alumnos), la borro de este if
                if ($mismoParalelo || $mismoProfesor || $compartenAlumnos) {
                    $conflictos[$i][] = $j;
                    $conflictos[$j][] = $i;
                }
            }
        }

        return $conflictos;
    }

    // Revisa si alguno de los bloques con los que choco ya agarro esta franja horaria
    private function vecinoTieneFranja(array $vecinos, array $bloques, int $franjaId): bool
    {
        foreach ($vecinos as $vecinoId) {
            if ($bloques[$vecinoId]['franja_id'] === $franjaId) {
                return true;
            }
        }
        return false;
    }

    // Busca la primera aula que este libre en esa franja y sirva para la materia
    private function buscarAulaLibre($aulas, array $ocupadas, int $franjaId, array $bloque): ?int
    {
        foreach ($aulas as $aula) {
            // Revisamos si el aula ya fue usada en esta hora
            $estaOcupada = isset($ocupadas[$franjaId][$aula->id]);

            // Revisamos que sea teorica con teorica o laboratorio con laboratorio
            // Si quiero que no importe el tipo de aula, pongo $tipoCorrecto = true;
            $tipoCorrecto = $aula->tipo === $bloque['tipo_aula'];

            // Revisamos que quepan todos los estudiantes inscritos
            // Si quiero ignorar la capacidad, pongo $alcanza = true;
            $alcanza = $aula->capacidad >= $bloque['capacidad'];

            if (!$estaOcupada && $tipoCorrecto && $alcanza) {
                return $aula->id;
            }
        }
        return null;
    }
}
