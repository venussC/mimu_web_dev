@extends('layouts.teacher')

@section('title', 'Evaluaciones · MIMU')

@section('page')

<div class="academic-toolbar">

    <div class="ttl">
        <h1>Evaluaciones</h1>
        <p>Gestiona las actividades evaluativas de tus estudiantes.</p>
    </div>

    <a class="btn"
       href="{{ route('teacher.assessments.create') }}">
        + Nueva evaluación
    </a>

</div>

@include('partials.flash')

<div class="academic-stats">

    <div class="academic-stat">
        <strong>{{ $assessmentsCount }}</strong>
        <span>Evaluaciones creadas</span>
    </div>

    <div class="academic-stat">
        <strong>{{ $gradesCount }}</strong>
        <span>Calificaciones registradas</span>
    </div>

    <div class="academic-stat">
        <strong>{{ $publishedCount }}</strong>
        <span>Calificaciones publicadas</span>
    </div>

</div>

<div class="academic-panel">

    <h3>Mis evaluaciones</h3>

    @if ($assessments->isEmpty())

        <p class="mut">
            Todavía no has creado evaluaciones.
        </p>

    @else

        <div class="tw">

            <table style="min-width:750px">

                <thead>
                    <tr>
                        <th>Evaluación</th>
                        <th>Fecha</th>
                        <th>Puntaje máximo</th>
                        <th>Notas publicadas</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach ($assessments as $assessment)

                        <tr>

                            <td class="academic-title-cell">

                                <strong>
                                    {{ $assessment->title }}
                                </strong>

                                <small>
                                    {{ $assessment->assignment_label }}
                                </small>

                            </td>

                            <td>
                                {{ $assessment->assessment_date
                                    ? \Carbon\Carbon::parse($assessment->assessment_date)->format('d/m/Y')
                                    : 'Sin fecha' }}
                            </td>

                            <td>
                                {{ number_format($assessment->max_score, 2) }}
                            </td>

                            <td>
                                {{ $assessment->published_count }}
                                de
                                {{ $assessment->grades_count }}
                            </td>

                            <td>

                                <a class="academic-action"
                                   href="{{ route('teacher.grades.show', $assessment->id) }}">
                                    Calificar
                                </a>

                                <a class="academic-action"
                                   href="{{ route('teacher.assessments.edit', $assessment->id) }}">
                                    Editar
                                </a>

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    @endif

</div>

<a class="btn alt"
   href="{{ route('teacher.academic.index') }}">
    Volver a Académico
</a>

@endsection