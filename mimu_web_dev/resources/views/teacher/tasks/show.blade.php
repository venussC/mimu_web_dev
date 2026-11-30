@extends('layouts.teacher')

@section('title', 'Detalle de tarea · MIMU')

@section('page')

@php

    $statusLabels = [
        'PUBLISHED' => 'Publicada',
        'DRAFT' => 'Borrador',
        'SCHEDULED' => 'Programada',
        'CLOSED' => 'Cerrada',
        'CANCELLED' => 'Cancelada',
    ];

    $isArchived = !empty($task->archived_at);

    $isPublished =
        $task->publication_status === 'PUBLISHED'
        && $task->published_at
        && \Carbon\Carbon::parse($task->published_at)->lte(now());

@endphp

<style>

    .task-archive-notice {
        display: flex;
        align-items: flex-start;
        gap: 16px;
        padding: 22px;
        margin-bottom: 22px;
        background: #F1F4F8;
        border: 1px solid #DCE3EC;
        border-radius: 14px;
        color: #14243E;
    }

    .task-archive-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 46px;
        height: 46px;
        flex-shrink: 0;
        background: #E0E6EF;
        border-radius: 12px;
    }

    .task-archive-content {
        flex: 1;
    }

    .task-archive-content h3 {
        margin: 0 0 8px;
        font-size: 16px;
        color: #14243E;
    }

    .task-archive-content p {
        margin: 0 0 8px;
        font-size: 14px;
        line-height: 1.6;
        color: #596579;
    }

    .task-archive-date {
        font-size: 12px;
        color: #748091;
    }

    .task-archived-badge {
        display: inline-block;
        padding: 8px 14px;
        background: #E8ECF1;
        color: #526174;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 600;
    }

    .task-restore-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border: none;
        border-radius: 9px;
        padding: 11px 18px;
        background: #E0F1E7;
        color: #326A4B;
        font-family: inherit;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }

    .task-restore-btn:hover {
        background: #CDE7D8;
    }

    .task-readonly {
        display: inline-block;
        padding: 7px 12px;
        background: #F0F2F5;
        color: #748091;
        border-radius: 8px;
        font-size: 12px;
    }

    .task-status-group {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    @media (max-width: 600px) {

        .task-archive-notice {
            flex-wrap: wrap;
        }

        .task-archive-content {
            min-width: 180px;
        }

    }

</style>

<div class="academic-toolbar">

    <div class="ttl">

        <h1>{{ $task->title }}</h1>

        <p>{{ $assignment->label }}</p>

    </div>

    <div class="task-status-group">

        @if ($isArchived)

            <span class="task-archived-badge">
                Archivada
            </span>

        @endif

        <span class="academic-status {{ $isPublished ? 'published' : ($task->publication_status === 'DRAFT' ? 'draft' : 'other') }}">

            {{ $statusLabels[$task->publication_status]
                ?? $task->publication_status }}

        </span>

    </div>

</div>

@include('partials.flash')

{{-- AVISO DE TAREA ARCHIVADA --}}

@if ($isArchived)

    <div class="task-archive-notice">

        <div class="task-archive-icon">

            <svg xmlns="http://www.w3.org/2000/svg"
                 width="24"
                 height="24"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.8"
                 stroke-linecap="round"
                 stroke-linejoin="round">

                <rect x="3" y="3" width="18" height="5" rx="1"/>

                <path d="M5 8v12a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8"/>

                <path d="M10 12h4"/>

            </svg>

        </div>

        <div class="task-archive-content">

            <h3>Esta tarea está archivada</h3>

            <p>
                Puedes consultar su información y el historial
                de entregas de los estudiantes.
            </p>

            <p>
                Para editar la tarea o modificar sus entregas,
                primero debes restaurarla.
            </p>

            <span class="task-archive-date">

                Archivada el

                {{ \Carbon\Carbon::parse($task->archived_at)
                    ->timezone($timezone)
                    ->format('d/m/Y h:i A') }}

            </span>

        </div>

        <form method="POST"
              action="{{ route('teacher.tasks.manage', $task->id) }}">

            @csrf
            @method('PATCH')

            <input type="hidden"
                   name="action"
                   value="restore">

            <button type="submit"
                    class="task-restore-btn"
                    onclick="return confirm('¿Deseas restaurar esta tarea?')">

                Restaurar tarea

            </button>

        </form>

    </div>

@endif

{{-- INFORMACIÓN GENERAL --}}

<div class="academic-panel">

    <h3>Información de la tarea</h3>

    <p class="academic-description">
        {{ $task->description }}
    </p>

    <div class="academic-fields-grid">

        <div>

            <p class="mut">Fecha de entrega</p>

            <strong>

                {{ $task->due_at
                    ? \Carbon\Carbon::parse($task->due_at)
                        ->timezone($timezone)
                        ->format('d/m/Y H:i')
                    : 'Sin fecha' }}

            </strong>

        </div>

        <div>

            <p class="mut">Destinatarios</p>

            <strong>

                {{ $groupRecipient
                    ? 'Grupo completo'
                    : 'Estudiantes específicos' }}

            </strong>

        </div>

    </div>

    {{-- ACCIONES DISPONIBLES --}}

    @unless ($isArchived)

        <div class="academic-actions">

            @if (in_array($task->publication_status, ['DRAFT', 'PUBLISHED']))

                <a class="academic-action"
                   href="{{ route('teacher.tasks.edit', $task->id) }}">

                    Editar tarea

                </a>

            @endif

            @if ($task->publication_status === 'DRAFT')

                <form method="POST"
                      action="{{ route('teacher.tasks.publish', $task->id) }}">

                    @csrf

                    <button class="btn"
                            type="submit"
                            onclick="return confirm('¿Deseas publicar esta tarea?')">

                        Publicar tarea

                    </button>

                </form>

            @endif

        </div>

    @endunless

</div>

{{-- INFORMACIÓN DE BORRADORES --}}

@if ($task->publication_status === 'DRAFT')

    <div class="academic-help">

        Esta tarea está guardada como borrador.
        Los tutores no podrán visualizarla hasta
        que sea publicada.

    </div>

    <div class="academic-panel">

        <h3>Estudiantes destinatarios</h3>

        @forelse ($recipientStudents as $student)

            <div class="academic-recipient">

                {{ $student->name }}
                {{ $student->last_name }}

            </div>

        @empty

            <p class="mut">
                No hay destinatarios activos.
            </p>

        @endforelse

    </div>

@else

    {{-- ESTADÍSTICAS DE CUMPLIMIENTO --}}

    <div class="academic-stats">

        <div class="academic-stat">

            <strong>{{ $deliveries->count() }}</strong>

            <span>Estudiantes asignados</span>

        </div>

        <div class="academic-stat">

            <strong>

                {{ $deliveries
                    ->where('status', 'SUBMITTED')
                    ->count() }}

            </strong>

            <span>Tareas entregadas</span>

        </div>

        <div class="academic-stat">

            <strong>

                {{ $deliveries
                    ->where('status', 'PENDING')
                    ->count() }}

            </strong>

            <span>Entregas pendientes</span>

        </div>

    </div>

    {{-- HISTORIAL DE ENTREGAS --}}

    <div class="academic-panel">

        <h3>Cumplimiento por estudiante</h3>

        @if ($isArchived)

            <p class="mut" style="margin-bottom: 16px;">

                Historial de entregas en modo de solo lectura.

            </p>

        @endif

        @if ($deliveries->isEmpty())

            <p class="mut">
                No existen asignaciones individuales.
            </p>

        @else

            <div class="tw">

                <table style="min-width:650px">

                    <thead>

                        <tr>
                            <th>Estudiante</th>
                            <th>Estado</th>
                            <th>Fecha de entrega realizada</th>
                            <th>Acción</th>
                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($deliveries as $delivery)

                            <tr>

                                <td class="l">

                                    {{ $delivery->name }}
                                    {{ $delivery->last_name }}

                                </td>

                                <td>

                                    <span class="academic-status {{ $delivery->status === 'SUBMITTED' ? 'submitted' : 'pending' }}">

                                        {{ $delivery->status === 'SUBMITTED'
                                            ? 'Entregada'
                                            : 'Pendiente' }}

                                    </span>

                                </td>

                                <td>

                                    {{ $delivery->submitted_at
                                        ? \Carbon\Carbon::parse($delivery->submitted_at)
                                            ->timezone($timezone)
                                            ->format('d/m/Y H:i')
                                        : '—' }}

                                </td>

                                <td>

                                    @if ($isPublished && !$isArchived)

                                        <form method="POST"
                                              action="{{ route('teacher.tasks.delivery', [$task->id, $delivery->id]) }}">

                                            @csrf
                                            @method('PATCH')

                                            <input type="hidden"
                                                   name="status"
                                                   value="{{ $delivery->status === 'SUBMITTED' ? 'PENDING' : 'SUBMITTED' }}">

                                            <button type="submit"
                                                    class="academic-action"
                                                    onclick="return confirm('¿Deseas cambiar el estado de esta entrega?')">

                                                {{ $delivery->status === 'SUBMITTED'
                                                    ? 'Marcar pendiente'
                                                    : 'Marcar entregada' }}

                                            </button>

                                        </form>

                                    @else

                                        <span class="task-readonly">

                                            Solo lectura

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

@endif

{{-- REGRESAR AL LISTADO --}}

<a class="btn alt"
   href="{{ route('teacher.tasks.index', [
       'archive' => $isArchived ? 'archived' : 'active'
   ]) }}">

    Volver a tareas

</a>

@endsection