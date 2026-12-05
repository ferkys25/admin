@extends('layouts.app')

@section('title', 'Mi Horario')

@section('content')
<!-- Alerta que explica que el usuario esta en modo de solo lectura -->
<div class="alert alert-warning border-0 shadow-sm d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="alert-heading fw-bold mb-1">
            <i class="bi bi-shield-lock-fill me-1"></i> Modo Solo Lectura (Usuario: {{ $user->name }})
        </h5>
        <p class="mb-0 small">
            Tu rol es <strong>{{ strtoupper($user->role) }}</strong>. El sistema restringió el acceso a la administración; solo tienes permisos para consultar horarios.
        </p>
    </div>
    @if($user->role === 'admin')
        <a href="{{ route('admin.dashboard') }}" class="btn udla-btn--primario btn-sm">Volver al Panel Admin</a>
    @endif
</div>

<div class="row">
    <!-- Tarjeta izquierda con la lista de materias asignadas -->
    <div class="col-md-4 mb-3">
        <div class="udla-tarjeta h-100">
            <div class="udla-tarjeta__cabecera">
                <i class="bi bi-book me-1 text-danger"></i> Carga Académica ({{ $periodoActual->nombre ?? 'Actual' }})
            </div>
            <ul class="list-group list-group-flush">
                @forelse($paralelos as $paralelo)
                    <li class="list-group-item">
                        <div class="fw-bold">{{ $paralelo->materia->nombre }}</div>
                        <div class="small text-muted">
                            Código: {{ $paralelo->materia->codigo }} | Paralelo {{ $paralelo->numero }}
                        </div>
                        <div class="small text-secondary">
                            Docente: {{ $paralelo->profesor->nombre_completo }}
                        </div>
                    </li>
                @empty
                    <li class="list-group-item text-center text-muted py-3">
                        No hay materias asignadas en este ciclo.
                    </li>
                @endforelse
            </ul>
        </div>
    </div>

    <!-- Tarjeta derecha con el horario real generado por Welsh-Powell -->
    <div class="col-md-8 mb-3">
        <div class="udla-tarjeta">
            <div class="udla-tarjeta__cabecera d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar-week me-1 text-danger"></i> Mi Cuadrícula Semanal</span>
                <span class="badge bg-success bg-opacity-10 text-success">Generado en BD</span>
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
