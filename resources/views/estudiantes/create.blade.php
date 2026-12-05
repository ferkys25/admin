@extends('layouts.app')

@section('title', 'Registrar Estudiante')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold text-dark mb-0">
                <i class="bi bi-person-plus text-danger me-2"></i>Registrar Estudiante
            </h4>
            <a href="{{ route('estudiantes.index') }}" class="btn btn-outline-secondary btn-sm">Volver</a>
        </div>

        <div class="udla-tarjeta">
            <div class="udla-tarjeta__cuerpo">
                <form action="{{ route('estudiantes.store') }}" method="POST">
                    @csrf

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="cedula" class="form-label fw-bold">Cédula (Módulo 10) *</label>
                            <input type="text" name="cedula" id="cedula" class="form-control @error('cedula') is-invalid @enderror" value="{{ old('cedula') }}" maxlength="10" required>
                            @error('cedula')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="correo" class="form-label fw-bold">Correo Institucional *</label>
                            <input type="email" name="correo" id="correo" class="form-control @error('correo') is-invalid @enderror" value="{{ old('correo') }}" required>
                            @error('correo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="nombre" class="form-label fw-bold">Nombres *</label>
                            <input type="text" name="nombre" id="nombre" class="form-control @error('nombre') is-invalid @enderror" value="{{ old('nombre') }}" required>
                            @error('nombre')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="apellido" class="form-label fw-bold">Apellidos *</label>
                            <input type="text" name="apellido" id="apellido" class="form-control @error('apellido') is-invalid @enderror" value="{{ old('apellido') }}" required>
                            @error('apellido')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="periodo_id" class="form-label fw-bold">Período de Matrícula</label>
                        <select name="periodo_id" id="periodo_id" class="form-select">
                            @foreach($periodos as $p)
                                <option value="{{ $p->id }}">{{ $p->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Materias que cursa este estudiante:</label>
                        <div class="border rounded p-3 bg-light" style="max-height: 180px; overflow-y: auto;">
                            @foreach($materias as $m)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="materias[]" value="{{ $m->id }}" id="est_m_{{ $m->id }}">
                                    <label class="form-check-label small" for="est_m_{{ $m->id }}">
                                        <strong>{{ $m->codigo }}</strong> - {{ $m->nombre }}
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('estudiantes.index') }}" class="btn btn-light">Cancelar</a>
                        <button type="submit" class="btn udla-btn--primario px-4">Guardar Estudiante</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
