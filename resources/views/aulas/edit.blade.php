@extends('layouts.app')

@section('title', 'Editar Aula')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold text-dark mb-0">
                <i class="bi bi-pencil-square text-danger me-2"></i>Editar Aula: {{ $aula->nombre }}
            </h4>
            <a href="{{ route('aulas.index') }}" class="btn btn-outline-secondary btn-sm">Volver</a>
        </div>

        <div class="udla-tarjeta">
            <div class="udla-tarjeta__cuerpo">
                <form action="{{ route('aulas.update', $aula) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="nombre" class="form-label fw-bold">Nombre o Código del Aula *</label>
                        <input type="text" name="nombre" id="nombre" class="form-control @error('nombre') is-invalid @enderror" value="{{ old('nombre', $aula->nombre) }}" required>
                        @error('nombre')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label for="capacidad" class="form-label fw-bold">Capacidad de Alumnos *</label>
                            <input type="number" name="capacidad" id="capacidad" class="form-control @error('capacidad') is-invalid @enderror" value="{{ old('capacidad', $aula->capacidad) }}" min="5" max="200" required>
                            @error('capacidad')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="tipo" class="form-label fw-bold">Tipo de Aula *</label>
                            <select name="tipo" id="tipo" class="form-select @error('tipo') is-invalid @enderror" required>
                                <option value="teorica" {{ old('tipo', $aula->tipo) === 'teorica' ? 'selected' : '' }}>Teórica</option>
                                <option value="laboratorio" {{ old('tipo', $aula->tipo) === 'laboratorio' ? 'selected' : '' }}>Laboratorio</option>
                            </select>
                            @error('tipo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('aulas.index') }}" class="btn btn-light">Cancelar</a>
                        <button type="submit" class="btn udla-btn--primario px-4">Actualizar Aula</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
