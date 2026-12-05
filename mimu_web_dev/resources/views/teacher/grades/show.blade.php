@extends('layouts.teacher')

@section('title', 'Registrar calificaciones · MIMU')

@section('page')

<div class="ttl">

    <h1>{{ $assessment->title }}</h1>

    <p>{{ $assignment->label }}</p>

</div>

@include('partials.flash')

<div class="academic-panel">

    <h3>Información de la evaluación</h3>

    <p class="academic-description">
        {{ $assessment->description }}
    </p>

    <div class="academic-fields-grid">

        <div>
            <p class="mut">Puntaje máximo</p>
            <strong>
                {{ number_format($assessment->max_score, 2) }}
            </strong>
        </div>

        <div>
            <p class="mut">Fecha de evaluación</p>
            <strong>
                {{ $assessment->assessment_date
                    ? \Carbon\Carbon::parse($assessment->assessment_date)->format('d/m/Y')
                    : 'Sin fecha' }}
            </strong>
        </div>

    </div>

</div>

<div class="academic-stats">

    <div class="academic-stat">

        <strong>{{ $students->count() }}</strong>

        <span>Estudiantes activos del grupo</span>

    </div>

    <div class="academic-stat">

        <strong>
            {{ $grades->whereIn('student_id', $students->pluck('id'))->count() }}
        </strong>

        <span>Calificaciones registradas</span>

    </div>

    <div class="academic-stat">

        <strong>
            {{ $grades->whereIn('student_id', $students->pluck('id'))->filter(
                fn ($grade) =>
                    $grade->published_at &&
                    \Carbon\Carbon::parse($grade->published_at)->lte(now())
            )->count() }}
        </strong>

        <span>Calificaciones publicadas</span>

    </div>

</div>

@if ($students->isEmpty())

    <div class="academic-panel">

        <p>No hay estudiantes activos en este grupo.</p>

    </div>

@else

    <form method="POST"
          action="{{ route('teacher.grades.store', $assessment->id) }}">

        @csrf

        <div class="academic-panel">

            <h3>Calificaciones por estudiante</h3>

            @foreach ($students as $student)

                @php

                    $grade = $grades->get($student->id);

                    $isPublished =
                        $grade?->published_at &&
                        \Carbon\Carbon::parse(
                            $grade->published_at
                        )->lte(now());

                @endphp

                <div class="grade-student-card">

                    <div class="academic-toolbar">

                        <strong>
                            {{ $student->name }}
                            {{ $student->last_name }}
                        </strong>

                        <span class="academic-status {{ $isPublished ? 'published' : 'draft' }}">

                            {{ $isPublished
                                ? 'Publicada'
                                : ($grade
                                    ? 'Sin publicar'
                                    : 'Sin calificar') }}

                        </span>

                    </div>

                    <div class="academic-fields-grid">

                        <div class="academic-field">

                            <label>
                                Calificación
                            </label>

                            <input type="number"
                                   name="grades[{{ $student->id }}][score]"
                                   min="0"
                                   max="{{ $assessment->max_score }}"
                                   step="0.01"
                                   value="{{ old('grades.'.$student->id.'.score', $grade?->score) }}"
                                   placeholder="0.00">

                            <small>
                                Puntaje máximo:
                                {{ number_format($assessment->max_score, 2) }}
                            </small>

                        </div>

                        <div class="academic-field">

                            <label>
                                Observaciones
                            </label>

                            <textarea name="grades[{{ $student->id }}][comment]"
                                      maxlength="1000"
                                      placeholder="Describe el desempeño del estudiante...">{{ old('grades.'.$student->id.'.comment', $grade?->comment) }}</textarea>

                        </div>

                    </div>

                </div>

            @endforeach

        </div>

        <div class="academic-help">

            Guardar calificaciones mantiene las notas nuevas
            sin publicar. Las notas previamente publicadas
            seguirán visibles y sus correcciones serán
            actualizadas inmediatamente.

            Los campos de calificación vacíos no se registrarán.

        </div>

        <div class="academic-actions">

            <button type="submit"
                    class="btn alt"
                    name="action"
                    value="SAVE">

                Guardar calificaciones

            </button>

            <button type="submit"
                    class="btn"
                    name="action"
                    value="PUBLISH"
                    onclick="return confirm('¿Deseas publicar todas las calificaciones ingresadas?')">

                Publicar calificaciones

            </button>

        </div>

    </form>

@endif

<div class="academic-actions">

    <a class="btn alt"
       href="{{ route('teacher.assessments.index') }}">

        Volver a evaluaciones

    </a>

    <a class="academic-action"
       href="{{ route('teacher.grades.index') }}">

        Ver todas las calificaciones

    </a>

</div>

@endsection