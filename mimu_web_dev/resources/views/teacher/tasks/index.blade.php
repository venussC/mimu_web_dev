@extends('layouts.teacher')

@section('title', 'Tareas · MIMU')

@section('page')

<div class="academic-toolbar">

    <div class="ttl">

        <h1>Tareas</h1>

        <p>
            Gestiona las actividades y entregas
            de tus estudiantes.
        </p>

    </div>

    <a class="btn"
       href="{{ route('teacher.tasks.create') }}">

        + Nueva tarea

    </a>

</div>

@include('partials.flash')

<div class="academic-stats">

    <div class="academic-stat">
        <strong>{{ $publishedCount }}</strong>
        <span>Tareas publicadas</span>
    </div>

    <div class="academic-stat">
        <strong>{{ $draftCount }}</strong>
        <span>Borradores</span>
    </div>

    <div class="academic-stat">
        <strong>{{ $pendingCount }}</strong>
        <span>Entregas pendientes</span>
    </div>

</div>

<div class="academic-panel">

    <div class="academic-toolbar">

        <h3>Mis tareas</h3>

        <input class="academic-search"
               id="taskSearch"
               aria-label="Buscar tarea"
               placeholder="Buscar tarea..."
               style="max-width:280px">

    </div>

    @if ($tasks->isEmpty())

        <p class="mut">
            Todavía no has creado tareas.
        </p>

    @else

        <div class="tw">

            <table style="min-width:750px">

                <thead>

                    <tr>
                        <th>Tarea</th>
                        <th>Fecha de entrega</th>
                        <th>Estado</th>
                        <th>Cumplimiento</th>
                        <th>Acción</th>
                    </tr>

                </thead>

                <tbody>

                    @foreach ($tasks as $task)

                        @php

                            $statusLabels = [
                                'PUBLISHED' => 'Publicada',
                                'DRAFT' => 'Borrador',
                                'SCHEDULED' => 'Programada',
                                'CLOSED' => 'Cerrada',
                                'CANCELLED' => 'Cancelada',
                            ];

                            $statusClass = match (
                                $task->publication_status
                            ) {
                                'PUBLISHED' => 'published',
                                'DRAFT' => 'draft',
                                default => 'other',
                            };

                            $progress = $task->students_count
                                ? round(
                                    $task->submitted_count
                                    / $task->students_count
                                    * 100
                                )
                                : 0;

                        @endphp

                        <tr data-search="{{ mb_strtolower($task->title.' '.$task->assignment_label) }}">

                            <td class="academic-title-cell">

                                <strong>
                                    {{ $task->title }}
                                </strong>

                                <small>
                                    {{ $task->assignment_label }}
                                </small>

                            </td>

                            <td>

                                {{ $task->due_at
                                    ? \Carbon\Carbon::parse($task->due_at)
                                        ->timezone($timezone)
                                        ->format('d/m/Y H:i')
                                    : 'Sin fecha' }}

                            </td>

                            <td>

                                <span class="academic-status {{ $statusClass }}">

                                    {{ $statusLabels[$task->publication_status]
                                        ?? $task->publication_status }}

                                </span>

                            </td>

                            <td>

                                @if ($task->publication_status === 'DRAFT')

                                    <span class="mut">
                                        Sin publicar
                                    </span>

                                @else

                                    {{ $task->submitted_count }}
                                    de
                                    {{ $task->students_count }}

                                    <div class="academic-progress">

                                        <span style="width:{{ $progress }}%"></span>

                                    </div>

                                @endif

                            </td>

                            <td>

                                <a class="academic-action"
                                   href="{{ route('teacher.tasks.show', $task->id) }}">

                                    Ver detalles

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

    document.getElementById('taskSearch')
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