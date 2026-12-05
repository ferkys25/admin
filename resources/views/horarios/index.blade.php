@extends('layouts.app')

@section('title', 'Generador de Horarios (Core)')

@section('content')
<!-- Encabezado del modulo principal -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">
            <i class="bi bi-calendar-check text-danger me-2"></i>Generador de Horarios (Welsh-Powell)
        </h3>
        <p class="text-muted mb-0">Genera automáticamente el horario sin choques de profesores, aulas ni estudiantes.</p>
    </div>
</div>

<!-- Panel de control para elegir el periodo y ejecutar el algoritmo -->
<div class="udla-tarjeta mb-4">
    <div class="udla-tarjeta__cuerpo">
        <div class="row g-3 align-items-end">
            <!-- Selector para ver los horarios de un periodo -->
            <div class="col-md-5">
                <form action="{{ route('horarios.index') }}" method="GET" class="d-flex gap-2">
                    <div class="flex-grow-1">
                        <label for="periodo_id" class="form-label fw-bold small">Período Académico:</label>
                        <select name="periodo_id" id="periodo_id" class="form-select" onchange="this.form.submit()">
                            @foreach($periodos as $p)
                                <option value="{{ $p->id }}" {{ $periodoId == $p->id ? 'selected' : '' }}>
                                    {{ $p->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>

            <!-- Botones para generar o limpiar el horario del periodo elegido -->
            <div class="col-md-7 d-flex gap-2 justify-content-md-end">
                @if($periodoId)
                    <form action="{{ route('horarios.generar') }}" method="POST">
                        @csrf
                        <input type="hidden" name="periodo_id" value="{{ $periodoId }}">
                        <button type="submit" class="btn udla-btn--primario px-4">
                            <i class="bi bi-cpu me-1"></i> Generar Horario Automático
                        </button>
                    </form>

                    <form action="{{ route('horarios.limpiar') }}" method="POST" onsubmit="return confirm('¿Seguro que deseas borrar el horario generado de este período?');">
                        @csrf
                        <input type="hidden" name="periodo_id" value="{{ $periodoId }}">
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-trash me-1"></i> Limpiar
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Cuadricula semanal con los horarios generados -->
<div class="udla-tarjeta">
    <div class="udla-tarjeta__cabecera d-flex justify-content-between align-items-center">
        <span><i class="bi bi-calendar-week text-danger me-2"></i>Horario General Generado ({{ $horarios->count() }} bloques asignados)</span>
        <div class="small fw-normal">
            <span class="badge bg-primary bg-opacity-25 text-primary me-1">Teórica</span>
            <span class="badge bg-success bg-opacity-25 text-success">Laboratorio</span>
        </div>
    </div>
    <div class="udla-tarjeta__cuerpo p-2">
        <div class="table-responsive">
            <table class="table table-bordered text-center align-middle mb-0 udla-horario">
                <thead class="table-light">
                    <tr>
                        <th>Franja</th>
                        @foreach($dias as $dia)
                            <th>{{ $dia }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($horasUnicas as $rangoHora)
                        <tr>
                            <td class="udla-horario__franja">{{ $rangoHora }}</td>
                            @foreach($dias as $dia)
                                @php
                                    // Buscamos todas las clases que cayeron en este dia y hora
                                    $clases = $horarios->filter(function ($h) use ($dia, $rangoHora) {
                                        $rango = substr((string) $h->franja->hora_inicio, 0, 5) . ' - ' . substr((string) $h->franja->hora_fin, 0, 5);
                                        return $h->franja->dia_semana === $dia && $rango === $rangoHora;
                                    });
                                @endphp
                                <td>
                                    @forelse($clases as $clase)
                                        <div class="udla-horario__clase {{ $clase->aula->tipo === 'laboratorio' ? 'udla-horario__clase--lab' : 'udla-horario__clase--teorica' }}">
                                            <div class="udla-horario__titulo">
                                                {{ $clase->paralelo->materia->nombre }} (P{{ $clase->paralelo->numero }})
                                            </div>
                                            <div class="udla-horario__detalle">
                                                <i class="bi bi-person"></i> {{ $clase->paralelo->profesor->nombre_completo }}
                                            </div>
                                            <div class="udla-horario__detalle">
                                                <i class="bi bi-building"></i> {{ $clase->aula->nombre }}
                                            </div>
                                        </div>
                                    @empty
                                        <span class="udla-horario__libre">Libre</span>
                                    @endforelse
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                No hay franjas horarias configuradas todavía.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
