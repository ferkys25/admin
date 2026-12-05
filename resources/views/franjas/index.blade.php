@extends('layouts.app')

@section('title', 'Franjas Horarias')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">
            <i class="bi bi-clock-history text-danger me-2"></i>Franjas Horarias
        </h3>
        <p class="text-muted mb-0">Bloques de tiempo disponibles para asignar las clases.</p>
    </div>
    <a href="{{ route('franjas.create') }}" class="btn udla-btn--primario shadow-sm">
        <i class="bi bi-plus-circle me-1"></i> Nueva Franja
    </a>
</div>

<div class="udla-tarjeta">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-4">Día de la Semana</th>
                        <th>Hora Inicio</th>
                        <th>Hora Fin</th>
                        <th class="text-end pe-4">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($franjas as $franja)
                        <tr>
                            <td class="ps-4 fw-bold text-dark">{{ $franja->dia_semana }}</td>
                            <td>{{ substr($franja->hora_inicio, 0, 5) }}</td>
                            <td>{{ substr($franja->hora_fin, 0, 5) }}</td>
                            <td class="text-end pe-4">
                                <form action="{{ route('franjas.destroy', $franja) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar esta franja horaria?');">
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
                            <td colspan="4" class="text-center py-4 text-muted">No hay franjas horarias registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($franjas->hasPages())
        <div class="card-footer bg-white border-0 py-3">
            {{ $franjas->links() }}
        </div>
    @endif
</div>
@endsection
