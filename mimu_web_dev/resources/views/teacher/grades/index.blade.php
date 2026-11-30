@extends('layouts.teacher')

@section('title', 'Calificaciones · MIMU')

@section('page')

<div class="academic-toolbar">

    <div class="ttl">

        <h1>Calificaciones</h1>

        <p>Consulta el desempeño académico de tus estudiantes.</p>

    </div>

    <a class="btn"
       href="{{ route('teacher.assessments.index') }}">

        Gestionar evaluaciones

    </a>

</div>

@include('partials.flash')

<div class="academic-stats">

    <div class="academic-stat">
        <strong>{{ $gradesCount }}</strong>
        <span>Calificaciones registradas</span>
    </div>

    <div class="academic-stat">
        <strong>{{ $publishedCount }}</strong>
        <span>Calificaciones publicadas</span>
    </div>

    <div class="academic-stat">
        <strong>{{ $draftCount }}</strong>
        <span>Calificaciones sin publicar</span>
    </div>

</div>

<div class="academic-panel">

    <div class="academic-toolbar">

        <h3>Historial de calificaciones</h3>

        <input class="academic-search"
               id="gradeSearch"
               aria-label="Buscar calificación"
               placeholder="Buscar estudiante o materia..."
               style="max-width:300px">

    </div>

    @if ($grades->isEmpty())

        <p class="mut">
            Todavía no hay calificaciones registradas.
        </p>

    @else

        <div class="tw">

            <table style="min-width:850px">

                <thead>

                    <tr>
                        <th>Estudiante</th>
                        <th>Evaluación</th>
                        <th>Calificación</th>
                        <th>Observación</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>

                </thead>

                <tbody>

                    @foreach ($grades as $grade)

                        @php

                            $published =
                                $grade->published_at &&
                                \Carbon\Carbon::parse(
                                    $grade->published_at
                                )->lte(now());

                        @endphp

                        <tr data-search="{{ mb_strtolower($grade->name.' '.$grade->last_name.' '.$grade->assessment_title.' '.$grade->assignment_label) }}">

                            <td class="l">

                                {{ $grade->name }}
                                {{ $grade->last_name }}

                            </td>

                            <td class="academic-title-cell">

                                <strong>
                                    {{ $grade->assessment_title }}
                                </strong>

                                <small>
                                    {{ $grade->assignment_label }}
                                </small>

                            </td>

                            <td>

                                <strong>

                                    {{ number_format($grade->score, 2) }}

                                </strong>

                                / {{ number_format($grade->max_score, 2) }}

                            </td>

                            <td style="max-width:230px; overflow-wrap:anywhere">

                                {{ $grade->comment ?: 'Sin observaciones' }}

                            </td>

                            <td>

                                <span class="academic-status {{ $published ? 'published' : 'draft' }}">

                                    {{ $published
                                        ? 'Publicada'
                                        : 'Sin publicar' }}

                                </span>

                            </td>

                            <td>

                                <a class="academic-action"
                                   href="{{ route('teacher.grades.show', $grade->assessment_id) }}">

                                    Gestionar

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

<script>

    document.getElementById('gradeSearch')
        .addEventListener('input', function () {

            const query = this.value.toLowerCase().trim();

            document.querySelectorAll('tr[data-search]')
                .forEach(function (row) {

                    row.hidden =
                        !row.dataset.search.includes(query);

                });

        });

</script>

@endsection