@extends('layouts.app')

@section('title', 'Mi Horario')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">
            <i class="bi bi-clock text-danger me-2"></i>Mi Horario
        </h3>
        <p class="text-muted mb-0">{{ $user->name }} • {{ $periodoActual->nombre ?? 'Período Actual' }}</p>
    </div>
    @if($user->role === 'admin')
        <a href="{{ route('admin.dashboard') }}" class="btn udla-btn--primario btn-sm">Panel Principal</a>
    @endif
</div>

<div class="row">
    <!-- Lista de materias asignadas o inscritas -->
    <div class="col-md-4 mb-3">
        <div class="udla-tarjeta h-100">
            <div class="udla-tarjeta__cabecera">
                <i class="bi bi-book me-1 text-danger"></i> Mis Materias
            </div>
            <ul class="list-group list-group-flush">
                @forelse($paralelos as $paralelo)
                    <li class="list-group-item">
                        <div class="fw-bold">{{ $paralelo->materia->nombre }}</div>
                        <div class="small text-muted">
                            {{ $paralelo->materia->codigo }} • Paralelo {{ $paralelo->numero }}
                        </div>
                        <div class="small text-secondary">
                            {{ $paralelo->profesor->nombre_completo }}
                        </div>
                    </li>
                @empty
                    <li class="list-group-item text-center text-muted py-3">
                        No hay materias asignadas en este período.
                    </li>
                @endforelse
            </ul>
        </div>
    </div>

    <!-- Cuadricula semanal de clases -->
    <div class="col-md-8 mb-3">
        <div class="udla-tarjeta">
            <div class="udla-tarjeta__cabecera">
                <i class="bi bi-calendar-week me-1 text-danger"></i> Horario Semanal
            </div>
            <div class="udla-tarjeta__cuerpo p-2">
                <div class="table-responsive">
                    <table class="table table-bordered text-center align-middle mb-0 small udla-horario">
                        <thead class="table-light">
                            <tr>
                                <th>Horario</th>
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
                                            $clases = $horarios->filter(function ($h) use ($dia, $rangoHora) {
                                                $rango = substr((string) $h->franja->hora_inicio, 0, 5) . ' - ' . substr((string) $h->franja->hora_fin, 0, 5);
                                                return $h->franja->dia_semana === $dia && $rango === $rangoHora;
                                            });
                                        @endphp
                                        <td>
                                            @forelse($clases as $clase)
                                                <div class="udla-horario__clase {{ $clase->aula->tipo === 'laboratorio' ? 'udla-horario__clase--lab' : 'udla-horario__clase--teorica' }}">
                                                    <div class="udla-horario__titulo">{{ $clase->paralelo->materia->nombre }}</div>
                                                    <div class="udla-horario__detalle">Paralelo {{ $clase->paralelo->numero }} • {{ $clase->aula->nombre }}</div>
                                                </div>
                                            @empty
                                                <span class="udla-horario__libre">Libre</span>
                                            @endforelse
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-3 text-muted">Aún no se han generado horarios para este período.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
