@extends('layouts.teacher')

@section('title', 'Nueva evaluación · MIMU')

@section('page')

<div class="ttl">
    <h1>Nueva evaluación</h1>
    <p>Crea una actividad para evaluar el aprendizaje.</p>
</div>

@include('partials.flash')

@if ($assignments->isEmpty())

    <div class="academic-panel">
        <p>No tienes asignaciones académicas activas.</p>
    </div>

@else

    <form method="POST"
          action="{{ route('teacher.assessments.store') }}">

        @csrf

        <div class="academic-panel">

            <h3>Información de la evaluación</h3>

            <div class="academic-field">

                <label for="teaching_assignment_id">
                    Grupo y materia
                </label>

                <select name="teaching_assignment_id"
                        id="teaching_assignment_id"
                        required>

                    <option value="">
                        Selecciona una asignación
                    </option>

                    @foreach ($assignments as $assignment)

                        <option value="{{ $assignment->id }}"
                            @selected(old('teaching_assignment_id') === $assignment->id)>

                            {{ $assignment->label }}

                        </option>

                    @endforeach

                </select>

            </div>

            <div class="academic-field">

                <label for="title">
                    Título de la evaluación
                </label>

                <input name="title"
                       id="title"
                       maxlength="200"
                       value="{{ old('title') }}"
                       placeholder="Ej. Reconocimiento de figuras"
                       required>

            </div>

            <div class="academic-field">

                <label for="description">
                    Descripción
                </label>

                <textarea name="description"
                          id="description"
                          maxlength="5000"
                          placeholder="Describe la actividad...">{{ old('description') }}</textarea>

            </div>

            <div class="academic-fields-grid">

                <div class="academic-field">

                    <label for="max_score">
                        Puntaje máximo
                    </label>

                    <input type="number"
                           name="max_score"
                           id="max_score"
                           min="0.01"
                           max="100"
                           step="0.01"
                           value="{{ old('max_score', 10) }}"
                           required>

                </div>

                <div class="academic-field">

                    <label for="assessment_date">
                        Fecha de evaluación
                    </label>

                    <input type="date"
                           name="assessment_date"
                           id="assessment_date"
                           value="{{ old('assessment_date', now('America/Panama')->toDateString()) }}"
                           required>

                </div>

            </div>

        </div>

        <div class="academic-help">
            Después de crear la evaluación podrás registrar
            las calificaciones individuales de los estudiantes.
        </div>

        <div class="academic-actions">

            <button type="submit" class="btn">
                Crear evaluación
            </button>

            <a class="btn alt"
               href="{{ route('teacher.assessments.index') }}">
                Cancelar
            </a>

        </div>

    </form>

@endif

@endsection