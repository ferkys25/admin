@extends('layouts.app')

@section('title', 'Nueva Franja Horaria')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold text-dark mb-0">
                <i class="bi bi-clock text-danger me-2"></i>Nueva Franja Horaria
            </h4>
            <a href="{{ route('franjas.index') }}" class="btn btn-outline-secondary btn-sm">Volver</a>
        </div>

        <div class="udla-tarjeta">
            <div class="udla-tarjeta__cuerpo">
                <form action="{{ route('franjas.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="dia_semana" class="form-label fw-bold">Día de la Semana *</label>
                        <select name="dia_semana" id="dia_semana" class="form-select" required>
                            <option value="Lunes">Lunes</option>
                            <option value="Martes">Martes</option>
                            <option value="Miercoles">Miércoles</option>
                            <option value="Jueves">Jueves</option>
                            <option value="Viernes">Viernes</option>
                            <option value="Sabado">Sábado</option>
                        </select>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label for="hora_inicio" class="form-label fw-bold">Hora de Inicio *</label>
                            <input type="time" name="hora_inicio" id="hora_inicio" class="form-control @error('hora_inicio') is-invalid @enderror" value="07:00" required>
                        </div>
                        <div class="col-md-6">
                            <label for="hora_fin" class="form-label fw-bold">Hora de Fin *</label>
                            <input type="time" name="hora_fin" id="hora_fin" class="form-control @error('hora_fin') is-invalid @enderror" value="09:00" required>
                            @error('hora_fin')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('franjas.index') }}" class="btn btn-light">Cancelar</a>
                        <button type="submit" class="btn udla-btn--primario px-4">Guardar Franja</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
