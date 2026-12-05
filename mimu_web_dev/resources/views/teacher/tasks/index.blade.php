@extends('layouts.teacher')

@section('title', 'Tareas · MIMU')

@section('page')

<style>
    .task-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 20px 0;
    }

    .task-tab {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        padding: 11px 18px;
        border: 1px solid #E4E5E7;
        border-radius: 10px;
        background: #FFFFFF;
        color: #14243E;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
    }

    .task-tab.selected {
        background: #14243E;
        border-color: #14243E;
        color: #FFFFFF;
    }

    .task-tab-count {
        background: rgba(128,128,128,.12);
        border-radius: 6px;
        padding: 3px 7px;
    }

    .task-archive-help {
        color: #687386;
        font-size: 13px;
        margin-bottom: 20px;
    }

    .task-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 7px;
    }

    .task-actions form {
        margin: 0;
    }

    .task-manage {
        border: none;
        border-radius: 8px;
        padding: 10px 13px;
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }

    .task-manage.archive {
        background: #FCE9DA;
        color: #98512E;
    }

    .task-manage.restore {
        background: #E1F2E8;
        color: #286447;
    }

    .task-manage.delete {
        background: #FCE8E8;
        color: #A83D3D;
    }

    .task-archived-badge {
        display: inline-block;
        background: #EEF0F4;
        color: #64748B;
        border-radius: 7px;
        padding: 6px 10px;
        font-size: 11px;
        margin-top: 6px;
    }

    .task-protected {
        display: block;
        color: #687386;
        font-size: 11px;
        margin-top: 7px;
    }

    .task-error {
        padding: 14px;
        background: #FCE8E8;
        color: #A83D3D;
        border-radius: 10px;
        margin-bottom: 15px;
    }
</style>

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

@if($errors->has('action'))

    <div class="task-error">
        {{ $errors->first('action') }}
    </div>

@endif

<div class="task-tabs">

    <a class="task-tab {{ $archive === 'active' ? 'selected' : '' }}"
       href="{{ route('teacher.tasks.index', ['archive' => 'active']) }}">

        Activas

        <span class="task-tab-count">
            {{ $activeCount }}
        </span>

    </a>

    <a class="task-tab {{ $archive === 'archived' ? 'selected' : '' }}"
       href="{{ route('teacher.tasks.index', ['archive' => 'archived']) }}">

        Archivadas

        <span class="task-tab-count">
            {{ $archivedCount }}
        </span>

    </a>

    <a class="task-tab {{ $archive === 'all' ? 'selected' : '' }}"
       href="{{ route('teacher.tasks.index', ['archive' => 'all']) }}">

        Todas

        <span class="task-tab-count">
            {{ $totalCount }}
        </span>

    </a>

</div>

<p class="task-archive-help">

    @if($archive === 'archived')

        Consulta y restaura las tareas archivadas.
        Sus entregas se conservan en el historial.

    @elseif($archive === 'all')

        Consulta todas tus tareas activas y archivadas.

    @else

        Gestiona tus tareas activas.
        Solo puedes archivar tareas sin entregas pendientes.

    @endif

</p>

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

        <h3>

            @if($archive === 'archived')
                Historial de tareas
            @elseif($archive === 'all')
                Todas mis tareas
            @else
                Mis tareas
            @endif

        </h3>

        <input class="academic-search"
               id="taskSearch"
               aria-label="Buscar tarea"
               placeholder="Buscar tarea..."
               style="max-width:280px">

    </div>

    @if($tasks->isEmpty())

        <p class="mut">

            @if($archive === 'archived')

                Todavía no tienes tareas archivadas.

            @else

                No hay tareas para mostrar.

            @endif

        </p>

    @else

        <div class="tw">

            <table style="min-width:900px">

                <thead>

                    <tr>
                        <th>Tarea</th>
                        <th>Fecha de entrega</th>
                        <th>Estado</th>
                        <th>Cumplimiento</th>
                        <th>Acciones</th>
                    </tr>

                </thead>

                <tbody>

                    @foreach($tasks as $task)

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

                            $isArchived = !empty(
                                $task->archived_at
                            );

                            $pendingDeliveries = max(
                                0,
                                $task->students_count
                                - $task->submitted_count
                            );

                            $canArchive =
                                !$isArchived
                                && $task->publication_status === 'PUBLISHED'
                                && !empty($task->published_at)
                                && \Carbon\Carbon::parse(
                                    $task->published_at
                                )->lte(now())
                                && $pendingDeliveries === 0;

                            $canDelete =
                                !$isArchived
                                && $task->publication_status === 'DRAFT'
                                && empty($task->published_at);

                        @endphp

                        <tr data-search="{{ mb_strtolower($task->title.' '.$task->assignment_label) }}">

                            <td class="academic-title-cell">

                                <strong>
                                    {{ $task->title }}
                                </strong>

                                <small>
                                    {{ $task->assignment_label }}
                                </small>

                                @if($isArchived)

                                    <small>

                                        Archivada el:

                                        {{ \Carbon\Carbon::parse(
                                            $task->archived_at
                                        )->timezone($timezone)
                                         ->format('d/m/Y H:i') }}

                                    </small>

                                @endif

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

                                @if($isArchived)

                                    <div>

                                        <span class="task-archived-badge">
                                            Archivada
                                        </span>

                                    </div>

                                @endif

                            </td>

                            <td>

                                @if($task->publication_status === 'DRAFT')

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

                                <div class="task-actions">

                                    <a class="academic-action"
                                       href="{{ route('teacher.tasks.show', $task->id) }}">

                                        Ver detalles

                                    </a>

                                    @if($isArchived)

                                        <form method="POST"
                                              action="{{ route('teacher.tasks.manage', $task->id) }}"
                                              onsubmit="return confirm('¿Deseas restaurar esta tarea?');">

                                            @csrf
                                            @method('PATCH')

                                            <input type="hidden"
                                                   name="action"
                                                   value="restore">

                                            <button type="submit"
                                                    class="task-manage restore">

                                                Restaurar

                                            </button>

                                        </form>

                                    @elseif($canArchive)

                                        <form method="POST"
                                              action="{{ route('teacher.tasks.manage', $task->id) }}"
                                              onsubmit="return confirm('¿Deseas archivar esta tarea? Sus entregas se conservarán.');">

                                            @csrf
                                            @method('PATCH')

                                            <input type="hidden"
                                                   name="action"
                                                   value="archive">

                                            <button type="submit"
                                                    class="task-manage archive">

                                                Archivar

                                            </button>

                                        </form>

                                    @elseif($canDelete)

                                        <form method="POST"
                                              action="{{ route('teacher.tasks.manage', $task->id) }}"
                                              onsubmit="return confirm('¿Deseas eliminar definitivamente este borrador? Esta acción no se puede deshacer.');">

                                            @csrf
                                            @method('PATCH')

                                            <input type="hidden"
                                                   name="action"
                                                   value="delete">

                                            <button type="submit"
                                                    class="task-manage delete">

                                                Eliminar borrador

                                            </button>

                                        </form>

                                    @endif

                                </div>

                                @if(
                                    !$isArchived
                                    && $task->publication_status === 'PUBLISHED'
                                    && $pendingDeliveries > 0
                                )

                                    <span class="task-protected">

                                        {{ $pendingDeliveries }}
                                        entrega(s) pendiente(s).

                                        No se puede archivar.

                                    </span>

                                @endif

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