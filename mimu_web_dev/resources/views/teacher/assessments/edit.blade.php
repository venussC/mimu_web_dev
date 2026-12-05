@extends('layouts.teacher')

@section('title', 'Editar evaluación · MIMU')

@section('page')

<div class="ttl">
    <h1>Editar evaluación</h1>
    <p>Actualiza la información de la actividad evaluativa.</p>
</div>

@include('partials.flash')

<form method="POST"
      action="{{ route('teacher.assessments.update', $assessment->id) }}">

    @csrf
    @method('PUT')

    <div class="academic-panel">

        <h3>Información de la evaluación</h3>

        <div class="academic-field">

            <label for="title">Título</label>

            <input name="title"
                   id="title"
                   maxlength="200"
                   value="{{ old('title', $assessment->title) }}"
                   required>

        </div>

        <div class="academic-field">

            <label for="description">Descripción</label>

            <textarea name="description"
                      id="description"
                      maxlength="5000">{{ old('description', $assessment->description) }}</textarea>

        </div>

        <div class="academic-fields-grid">

            <div class="academic-field">

                <label for="max_score">Puntaje máximo</label>

                <input type="number"
                       name="max_score"
                       id="max_score"
                       min="0.01"
                       max="100"
                       step="0.01"
                       value="{{ old('max_score', $assessment->max_score) }}"
                       required>

            </div>

            <div class="academic-field">

                <label for="assessment_date">
                    Fecha de evaluación
                </label>

                <input type="date"
                       name="assessment_date"
                       id="assessment_date"
                       value="{{ old('assessment_date', $assessment->assessment_date) }}"
                       required>

            </div>

        </div>

    </div>

    <div class="academic-help">
        El puntaje máximo no podrá modificarse si la
        evaluación ya tiene calificaciones registradas.
    </div>

    <div class="academic-actions">

        <button type="submit" class="btn">
            Guardar cambios
        </button>

        <a class="btn alt"
           href="{{ route('teacher.assessments.index') }}">
            Cancelar
        </a>

    </div>

</form>

@endsection