@extends('layouts.app')

@section('title', 'Gestión de Aulas')

@section('content')
<!-- Encabezado y boton para crear un aula nueva -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">
            <i class="bi bi-building text-danger me-2"></i>Gestión de Aulas
        </h3>
        <p class="text-muted mb-0">Salones teóricos y laboratorios disponibles para asignar clases.</p>
    </div>
    <a href="{{ route('aulas.create') }}" class="btn udla-btn--primario shadow-sm">
        <i class="bi bi-plus-circle me-1"></i> Nueva Aula
    </a>
</div>

<div class="udla-tarjeta">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-4">Nombre del Aula</th>
                        <th>Capacidad</th>
                        <th>Tipo</th>
                        <th class="text-end pe-4">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($aulas as $aula)
                        <tr>
                            <td class="ps-4 fw-bold text-dark">{{ $aula->nombre }}</td>
                            <td>{{ $aula->capacidad }} estudiantes</td>
                            <td>
                                @if($aula->tipo === 'laboratorio')
                                    <span class="badge bg-success bg-opacity-10 text-success">Laboratorio</span>
                                @else
                                    <span class="badge bg-primary bg-opacity-10 text-primary">Teórica</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('aulas.edit', $aula) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('aulas.destroy', $aula) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar esta aula?');">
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
                            <td colspan="4" class="text-center py-4 text-muted">No hay aulas registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($aulas->hasPages())
        <div class="card-footer bg-white border-0 py-3">
            {{ $aulas->links() }}
        </div>
    @endif
</div>
@endsection
