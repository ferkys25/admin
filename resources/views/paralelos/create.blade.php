@extends('layouts.app')

@section('title', 'Nuevo Paralelo')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold text-dark mb-0">
                <i class="bi bi-diagram-3 text-danger me-2"></i>Nuevo Paralelo
            </h4>
            <a href="{{ route('paralelos.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Volver
            </a>
        </div>

        <div class="udla-tarjeta">
            <div class="udla-tarjeta__cuerpo">
                <form action="{{ route('paralelos.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="periodo_id" class="form-label fw-bold">Período Académico *</label>
                        <select name="periodo_id" id="periodo_id" class="form-select @error('periodo_id') is-invalid @enderror" required>
                            <option value="">-- Seleccione un período --</option>
                            @foreach($periodos as $periodo)
                                <option value="{{ $periodo->id }}" {{ old('periodo_id') == $periodo->id ? 'selected' : '' }}>
                                    {{ $periodo->nombre }}
                                </option>
                            @endforeach
                        </select>
                        @error('periodo_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="materia_id" class="form-label fw-bold">Materia *</label>
                        <select name="materia_id" id="materia_id" class="form-select @error('materia_id') is-invalid @enderror" required>
                            <option value="">-- Seleccione una materia --</option>
                            @foreach($materias as $materia)
                                <option value="{{ $materia->id }}" {{ old('materia_id') == $materia->id ? 'selected' : '' }}>
                                    [{{ $materia->codigo }}] {{ $materia->nombre }} ({{ ucfirst($materia->tipo_aula) }})
                                </option>
                            @endforeach
                        </select>
                        @error('materia_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="profesor_id" class="form-label fw-bold">Profesor *</label>
                        <select name="profesor_id" id="profesor_id" class="form-select @error('profesor_id') is-invalid @enderror" required disabled>
                            <option value="">-- Seleccione una materia primero --</option>
                        </select>
                        <div id="profesor-mensaje" class="form-text text-muted"></div>
                        @error('profesor_id')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="numero" class="form-label fw-bold">Número de Paralelo *</label>
                        <input type="text" name="numero" id="numero" class="form-control @error('numero') is-invalid @enderror" value="{{ old('numero', '1') }}" placeholder="Ej: 1, 2" required>
                        @error('numero')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="{{ route('paralelos.index') }}" class="btn btn-light">Cancelar</a>
                        <button type="submit" class="btn udla-btn--primario px-4">Guardar Paralelo</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Este pedazo de javascript se ejecuta cuando el usuario elige otra materia en el select
document.getElementById('materia_id').addEventListener('change', function () {
    // Guardamos el id de la materia que acaban de elegir
    var materiaId = this.value;
    // Agarramos el select de profesores y el texto de abajo para irlos cambiando
    var selectProfesor = document.getElementById('profesor_id');
    var mensaje = document.getElementById('profesor-mensaje');

    // Si volvieron a dejar la opcion vacia, bloqueamos otra vez el select de profesores
    if (!materiaId) {
        selectProfesor.innerHTML = '<option value="">-- Seleccione una materia primero --</option>';
        selectProfesor.disabled = true;
        mensaje.textContent = '';
        return;
    }

    // Mientras consulta al servidor mostramos Cargando
    selectProfesor.innerHTML = '<option value="">Cargando...</option>';
    selectProfesor.disabled = true;

    // Fetch le pregunta por detras a Laravel que profesores pueden dar esa materia (sin recargar la pagina)
    fetch('/admin/materias/' + materiaId + '/profesores')
        .then(function (response) {
            // Convertimos la respuesta que llego en formato JSON para poder leerla en javascript
            return response.json();
        })
        .then(function (data) {
            // Aqui viene la lista de profesores desde ParaleloController@getProfesoresPorMateria
            var profesores = data.profesores;
            // Limpiamos las opciones viejas del select
            selectProfesor.innerHTML = '';

            // Si esa materia no tiene ningun profesor asignado en profesor_materia, avisamos
            if (profesores.length === 0) {
                selectProfesor.innerHTML = '<option value="">-- No hay profesores habilitados --</option>';
                selectProfesor.disabled = true;
                mensaje.textContent = 'Esta materia no tiene profesores asignados todavía.';
            } else {
                // Ponemos la primera opcion por defecto
                selectProfesor.innerHTML = '<option value="">-- Seleccione un profesor --</option>';

                // Recorremos cada profesor y creamos una etiqueta <option> dentro del select
                profesores.forEach(function (prof) {
                    var option = document.createElement('option');
                    option.value = prof.id;
                    // Si quiero cambiar como se ve el texto de cada profesor en la lista, cambio esta linea
                    option.textContent = prof.apellido + ' ' + prof.nombre + ' (' + prof.cedula + ')';
                    selectProfesor.appendChild(option);
                });

                // Quitamos el bloqueo para que el usuario ya pueda elegir profesor
                selectProfesor.disabled = false;
                mensaje.textContent = '';
            }
        })
        .catch(function (error) {
            // Si algo fallo con la conexion o el servidor, lo mostramos en consola
            console.error('Error:', error);
            selectProfesor.innerHTML = '<option value="">Error al cargar</option>';
        });
});
</script>
@endpush
