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

    $isPublished =
        $task->publication_status === 'PUBLISHED'
        && $task->published_at
        && \Carbon\Carbon::parse($task->published_at)->lte(now());

@endphp

<div class="academic-toolbar">

    <div class="ttl">

        <h1>{{ $task->title }}</h1>

        <p>{{ $assignment->label }}</p>

    </div>

    <span class="academic-status {{ $isPublished ? 'published' : ($task->publication_status === 'DRAFT' ? 'draft' : 'other') }}">

        {{ $statusLabels[$task->publication_status]
            ?? $task->publication_status }}

    </span>

</div>

@include('partials.flash')

<div class="academic-panel">

    <h3>Información de la tarea</h3>

    <p class="academic-description">{{ $task->description }}</p>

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

</div>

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

    <div class="academic-panel">

        <h3>Cumplimiento por estudiante</h3>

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

                                    @if ($isPublished)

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

                                        <span class="mut">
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

<a class="btn alt"
   href="{{ route('teacher.tasks.index') }}">

    Volver a tareas

</a>

@endsection