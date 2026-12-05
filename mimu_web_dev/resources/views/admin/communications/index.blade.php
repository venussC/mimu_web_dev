
@extends('layouts.admin')

@section('title', $config['title'] . ' | MIMU')

@section('page')

@include('admin.communications.styles')

@include('admin.communications.archive-filters')

@php

    $statusLabels = [
        'PUBLISHED' => 'Publicado',
        'DRAFT' => 'Borrador',
        'SCHEDULED' => 'Programado',
        'CLOSED' => 'Cerrado',
        'CANCELLED' => 'Cancelado'
    ];

    $statusColors = [
        'PUBLISHED' => 'ac-published',
        'DRAFT' => 'ac-draft'
    ];

    $eventTypes = [
        'MEETING' => 'Reunión',
        'ACTIVITY' => 'Actividad',
        'REMINDER' => 'Recordatorio',
        'SUBMISSION' => 'Entrega'
    ];

    $filters = request()->only([
        'search',
        'origin',
        'status'
    ]);

    $descriptions = [
        'avisos' => 'Gestiona y supervisa los avisos de toda la institución.',
        'calendario' => 'Consulta y organiza las actividades y eventos escolares.',
        'mensajes' => 'Gestiona los comunicados dirigidos a padres y tutores.'
    ];

@endphp

<div class="ac-header">

    <div>

        <h1>
    {{ $config['title'] }}
    {{ $module === 'calendario' ? 'institucional' : 'institucionales' }}
</h1>

        <p>{{ $descriptions[$module] }}</p>

    </div>

    <a class="ac-btn"
       href="{{ route('admin.communications.create', [
            'module' => $module
       ]) }}">

        + Crear {{ $config['singular'] }}

    </a>

</div>

@include('partials.flash')

<div class="ac-summary">

    <div class="ac-stat">

        <span>Total de registros</span>

        <strong>{{ $total }}</strong>

    </div>

    <div class="ac-stat">

        <span>Publicados</span>

        <strong style="color: #397650;">
            {{ $published }}
        </strong>

    </div>

    <div class="ac-stat">

        <span>Borradores</span>

        <strong style="color: #b48330;">
            {{ $drafts }}
        </strong>

    </div>

</div>

{{-- FILTROS --}}

<div class="ac-panel">

    <h3>Filtrar publicaciones</h3>

    <form method="GET"
    action="{{ route('admin.communications.index', [
        'module' => $module
    ]) }}"
    class="ac-filters">

    <input type="hidden"
           name="archive"
           value="{{ $archive ?? 'active' }}">

        @if($module === 'calendario')

            <input type="hidden"
                   name="month"
                   value="{{ $month }}">

            <input type="hidden"
                   name="date"
                   value="{{ $selectedDate }}">

        @endif

        <div class="ac-field">

            <label>Buscar</label>

            <input type="text"
                   name="search"
                   value="{{ $search }}"
                   placeholder="Título o contenido">

        </div>

        <div class="ac-field">

            <label>Autor</label>

            <select name="origin">

                <option value="">
                    Todas las publicaciones
                </option>

                <option value="own"
                    @selected($origin === 'own')>

                    Mis publicaciones

                </option>

                <option value="others"
                    @selected($origin === 'others')>

                    Otros autores

                </option>

            </select>

        </div>

        <div class="ac-field">

            <label>Estado</label>

            <select name="status">

                <option value="">
                    Todos los estados
                </option>

                @foreach($statusLabels as $key => $label)

                    <option value="{{ $key }}"
                        @selected($status === $key)>

                        {{ $label }}

                    </option>

                @endforeach

            </select>

        </div>

        <div style="display:flex; gap:8px;">

            <button type="submit" class="ac-btn">
                Consultar
            </button>

            <a class="ac-btn ac-secondary"
               href="{{ route('admin.communications.index', [
                    'module' => $module
               ]) }}">

                Limpiar

            </a>

        </div>

    </form>

</div>

{{-- CALENDARIO MENSUAL --}}

@if($module === 'calendario' && ($archive ?? 'active') === 'archived')

    @include('shared.archived-events', [
        'historyRole' => 'admin'
    ])

@elseif($module === 'calendario')

    <div class="ac-calendar-layout">

        <div class="ac-panel">

            <div class="ac-calendar-head">

                <h2>{{ $monthTitle }}</h2>

                <div style="display:flex; gap:6px;">

                    <a class="ac-btn ac-secondary"
                       href="{{ route(
                            'admin.communications.index',
                            array_merge($filters, [
                                'module' => $module,
                                'month' => $previousMonth
                            ])
                       ) }}">

                        ‹

                    </a>

                    <a class="ac-btn ac-secondary"
                       href="{{ route(
                            'admin.communications.index',
                            array_merge($filters, [
                                'module' => $module,
                                'month' => substr($today, 0, 7),
                                'date' => $today
                            ])
                       ) }}">

                        Hoy

                    </a>

                    <a class="ac-btn ac-secondary"
                       href="{{ route(
                            'admin.communications.index',
                            array_merge($filters, [
                                'module' => $module,
                                'month' => $nextMonth
                            ])
                       ) }}">

                        ›

                    </a>

                </div>

            </div>

            <div class="ac-calendar-scroll">

                <div class="ac-calendar">

                    @foreach([
                        'Lun', 'Mar', 'Mié', 'Jue',
                        'Vie', 'Sáb', 'Dom'
                    ] as $weekday)

                        <div class="ac-weekday">
                            {{ $weekday }}
                        </div>

                    @endforeach

                    @foreach($calendarDays as $day)

                        <a class="ac-day
                            {{ !$day['current_month']
                                ? 'ac-day-other' : '' }}
                            {{ $day['date'] === $selectedDate
                                ? 'ac-day-selected' : '' }}
                            {{ $day['date'] === $today
                                ? 'ac-day-today' : '' }}"

                           href="{{ route(
                                'admin.communications.index',
                                array_merge($filters, [
                                    'module' => $module,
                                    'month' => substr($day['date'], 0, 7),
                                    'date' => $day['date']
                                ])
                           ) }}">

                            <span class="ac-day-number">
                                {{ $day['number'] }}
                            </span>

                            @foreach($day['events']->take(3) as $event)

                                <span class="ac-event
                                    {{ $event->publication_status === 'DRAFT'
                                        ? 'ac-event-draft'
                                        : (
                                            $event->publication_status !== 'PUBLISHED'
                                            ? 'ac-event-other' : ''
                                        )
                                    }}">

                                    {{ $event->title }}

                                </span>

                            @endforeach

                            @if($day['events']->count() > 3)

                                <small>

                                    +{{ $day['events']->count() - 3 }}

                                </small>

                            @endif

                        </a>

                    @endforeach

                </div>

            </div>

        </div>

        {{-- EVENTOS DEL DÍA SELECCIONADO --}}

        <div class="ac-panel">

            <h3>

                {{
                    ucfirst(
                        \Illuminate\Support\Carbon::parse($selectedDate)
                            ->locale('es')
                            ->translatedFormat('l, d \d\e F')
                    )
                }}

            </h3>

            <p class="ac-help">

                {{ $selectedEvents->count() }}

                {{ $selectedEvents->count() === 1
                    ? 'evento registrado'
                    : 'eventos registrados' }}

            </p>

            @forelse($selectedEvents as $event)

                <div class="ac-day-details">

                    <span class="ac-pill {{
                        $statusColors[$event->publication_status]
                            ?? 'ac-neutral'
                    }}">

                        {{
                            $statusLabels[$event->publication_status]
                                ?? $event->publication_status
                        }}

                    </span>

                    <h4>{{ $event->title }}</h4>

                    <div class="ac-description">{{ $event->description }}</div>

                    <div class="ac-meta">

                        <span>

                            <strong>Tipo:</strong>

                            {{ $eventTypes[$event->event_type]
                                ?? $event->event_type }}

                        </span>

                        <span>

                            <strong>Inicio:</strong>

                            {{
                                \Illuminate\Support\Carbon::parse(
                                    $event->starts_at
                                )
                                    ->setTimezone($timezone)
                                    ->format('d/m/Y h:i A')
                            }}

                        </span>

                        @if($event->ends_at)

                            <span>

                                <strong>Finaliza:</strong>

                                {{
                                    \Illuminate\Support\Carbon::parse(
                                        $event->ends_at
                                    )
                                        ->setTimezone($timezone)
                                        ->format('d/m/Y h:i A')
                                }}

                            </span>

                        @endif

                        @if($event->location)

                            <span>

                                <strong>Lugar:</strong>

                                {{ $event->location }}

                            </span>

                        @endif

                        <span>

                            <strong>Autor:</strong>

                            {{ $event->author_name }}

                            {{ $event->author_last_name }}

                        </span>

                        <span>

                            <strong>Destinatarios:</strong>

                            {{ $audiences[$event->id] ?? 'Sin destinatarios' }}

                        </span>

                    </div>

                    @if(
                        $event->created_by === $userId &&
                        $event->publication_status === 'DRAFT'
                    )

                        <div class="ac-actions">

                            <a class="ac-btn"
                               href="{{ route(
                                    'admin.communications.edit',
                                    [
                                        'module' => $module,
                                        'id' => $event->id
                                    ]
                               ) }}">

                                Editar borrador

                            </a>

                        </div>

                    @endif

@if($event->created_by === $userId)
    @include('admin.communications.archive-actions', ['item' => $event])
@endif



                </div>

            @empty

                <div class="ac-empty">

                    <h3>Sin eventos</h3>

                    <p>No hay eventos para esta fecha.</p>

                </div>

            @endforelse

        </div>

    </div>

@else

    {{-- LISTADO DE AVISOS Y MENSAJES --}}

    @if($items->count())

        <div class="ac-list">

            @foreach($items as $item)

                <article class="ac-item">

                    <div class="ac-item-top">

                        <span class="ac-pill {{
                            $statusColors[$item->publication_status]
                                ?? 'ac-neutral'
                        }}">

                            {{
                                $statusLabels[$item->publication_status]
                                    ?? $item->publication_status
                            }}

                        </span>

                        <span class="ac-pill ac-neutral">

                            {{ $item->created_by === $userId
                                ? 'Mi publicación'
                                : 'Otro autor' }}

                        </span>

                    </div>

                    <h3>{{ $item->title }}</h3>

                    <div class="ac-description">{{ $item->{$config['body']} }}</div>

                    <div class="ac-meta">

                        <span>

                            <strong>Autor:</strong>

                            {{ $item->author_name }}

                            {{ $item->author_last_name }}

                        </span>

                        <span>

                            <strong>Destinatarios:</strong>

                            {{ $audiences[$item->id] ?? 'Sin destinatarios' }}

                        </span>

                        <span>

                            <strong>Fecha de creación:</strong>

                            {{
                                \Illuminate\Support\Carbon::parse(
                                    $item->created_at
                                )
                                    ->setTimezone($timezone)
                                    ->format('d/m/Y h:i A')
                            }}

                        </span>

                        @if($item->published_at)

                            <span>

                                <strong>Publicado:</strong>

                                {{
                                    \Illuminate\Support\Carbon::parse(
                                        $item->published_at
                                    )
                                        ->setTimezone($timezone)
                                        ->format('d/m/Y h:i A')
                                }}

                            </span>

                        @endif

                    </div>

                    @if(
                        $item->created_by === $userId &&
                        $item->publication_status === 'DRAFT'
                    )

                        <div class="ac-actions">

                            <a class="ac-btn"
                               href="{{ route(
                                    'admin.communications.edit',
                                    [
                                        'module' => $module,
                                        'id' => $item->id
                                    ]
                               ) }}">

                                Editar borrador

                            </a>

                        </div>

                    @endif

                @if($item->created_by === $userId)
    @include('admin.communications.archive-actions', ['item' => $item])
@endif

</article>

            @endforeach

        </div>

        @if($items->hasPages())

            <div class="ac-pagination">

                @if(!$items->onFirstPage())

                    <a class="ac-btn ac-secondary"
                       href="{{ $items->previousPageUrl() }}">

                        Anterior

                    </a>

                @endif

                <span class="ac-help">

                    Página {{ $items->currentPage() }}

                    de {{ $items->lastPage() }}

                </span>

                @if($items->hasMorePages())

                    <a class="ac-btn ac-secondary"
                       href="{{ $items->nextPageUrl() }}">

                        Siguiente

                    </a>

                @endif

            </div>

        @endif

    @else

        <div class="ac-panel ac-empty">

            <h3>No hay publicaciones</h3>

            <p>

                Crea una nueva publicación o modifica los filtros.

            </p>

            <a class="ac-btn"
               href="{{ route('admin.communications.create', [
                    'module' => $module
               ]) }}">

                + Crear {{ $config['singular'] }}

            </a>

        </div>

    @endif

@endif

@endsection
