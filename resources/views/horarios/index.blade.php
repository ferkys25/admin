@extends('layouts.app')

@section('title', 'Horarios')

@section('content')
<!-- Titulo principal de la pantalla de horarios -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">
            <i class="bi bi-calendar-check text-danger me-2"></i>Horarios
        </h3>
        <p class="text-muted mb-0">Generación y consulta de horarios por período académico.</p>
    </div>
</div>

<!-- Cajita blanca donde elegimos el periodo y presionamos Generar Horario -->
<div class="udla-tarjeta mb-4">
    <div class="udla-tarjeta__cuerpo">
        <div class="row g-3 align-items-end">
            <!-- Cuando cambiamos el periodo en este select, recarga la pagina mostrando ese periodo -->
            <div class="col-md-5">
                <form action="{{ route('horarios.index') }}" method="GET">
                    <label for="periodo_id" class="form-label fw-bold small">Período Académico:</label>
                    <select name="periodo_id" id="periodo_id" class="form-select" onchange="this.form.submit()">
                        @foreach($periodos as $p)
                            <option value="{{ $p->id }}" {{ $periodoId == $p->id ? 'selected' : '' }}>
                                {{ $p->nombre }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>

            <!-- Botones de accion: Generar llama a HorarioController@generar y Limpiar borra los horarios -->
            <div class="col-md-7 d-flex gap-2 justify-content-md-end">
                @if($periodoId)
                    <form action="{{ route('horarios.generar') }}" method="POST">
                        @csrf
                        <input type="hidden" name="periodo_id" value="{{ $periodoId }}">
                        <button type="submit" class="btn udla-btn--primario px-4">
                            <i class="bi bi-calendar-plus me-1"></i> Generar Horario
                        </button>
                    </form>

                    <form action="{{ route('horarios.limpiar') }}" method="POST" onsubmit="return confirm('¿Seguro que deseas borrar el horario de este período?');">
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

<!-- Tabla semanal donde se dibujan todos los bloques generados -->
<div class="udla-tarjeta">
    <div class="udla-tarjeta__cabecera d-flex justify-content-between align-items-center">
        <span><i class="bi bi-calendar-week text-danger me-2"></i>Horario Semanal ({{ $horarios->count() }} bloques)</span>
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
                        <!-- Dibujamos una columna por cada dia que mando el controlador -->
                        @foreach($dias as $dia)
                            <th>{{ $dia }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <!-- Por cada fila de hora (ej: 07:00 - 09:00) revisamos cada dia -->
                    @forelse($horasUnicas as $rangoHora)
                        <tr>
                            <td class="udla-horario__franja">{{ $rangoHora }}</td>
                            @foreach($dias as $dia)
                                @php
                                    // Filtramos para sacar solo las clases que cayeron en este dia y en esta hora
                                    $clases = $horarios->filter(function ($h) use ($dia, $rangoHora) {
                                        $rango = substr((string) $h->franja->hora_inicio, 0, 5) . ' - ' . substr((string) $h->franja->hora_fin, 0, 5);
                                        return $h->franja->dia_semana === $dia && $rango === $rangoHora;
                                    });
                                @endphp
                                <td>
                                    <!-- Si hay clases en esta celda, las pintamos azul o verde segun el tipo de aula -->
                                    <!-- Si quiero cambiar los colores de estas cajitas, los cambio en public/css/estilos.css -->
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
                                        <!-- Si ninguna clase cayo en esta hora mostramos Libre -->
                                        <span class="udla-horario__libre">Libre</span>
                                    @endforelse
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No hay franjas horarias registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
