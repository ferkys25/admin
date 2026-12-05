@extends('layouts.app')

@section('title', 'Gestión de Estudiantes')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">
            <i class="bi bi-people text-danger me-2"></i>Gestión de Estudiantes
        </h3>
        <p class="text-muted mb-0">Alumnos registrados y sus materias inscritas para evitar choques de horario.</p>
    </div>
    <a href="{{ route('estudiantes.create') }}" class="btn udla-btn--primario shadow-sm">
        <i class="bi bi-person-plus me-1"></i> Nuevo Estudiante
    </a>
</div>

<div class="udla-tarjeta mb-4">
    <div class="udla-tarjeta__cuerpo p-3">
        <form action="{{ route('estudiantes.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Buscar por nombre, apellido o cédula..." value="{{ $search }}">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-secondary">Buscar</button>
                @if($search)
                    <a href="{{ route('estudiantes.index') }}" class="btn btn-link">Limpiar</a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="udla-tarjeta">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-4">Estudiante / Cédula</th>
                        <th>Correo Institucional</th>
                        <th>Materias Inscritas</th>
                        <th class="text-end pe-4">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($estudiantes as $est)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark">{{ $est->nombre_completo }}</div>
                                <small class="text-muted">C.I.: {{ $est->cedula }}</small>
                            </td>
                            <td>{{ $est->correo }}</td>
                            <td>
                                @if($est->materias->isNotEmpty())
                                    @foreach($est->materias as $m)
                                        <span class="badge bg-light text-dark border">{{ $m->codigo }}</span>
                                    @endforeach
                                @else
                                    <span class="text-muted small">Sin materias inscritas</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('estudiantes.edit', $est) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('estudiantes.destroy', $est) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar estudiante?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">No hay estudiantes registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($estudiantes->hasPages())
        <div class="card-footer bg-white border-0 py-3">
            {{ $estudiantes->links() }}
        </div>
    @endif
</div>
@endsection
