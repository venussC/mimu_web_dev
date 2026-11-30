@extends('layouts.teacher')

@section('title', $label . ' · MIMU')

@section('page')

@include('teacher.communications.styles')

@include('teacher.communications.archive-filters')

<style>

    /* ========================================
       CALENDARIO MENSUAL MIMU
    ======================================== */

    .mcal-layout {
        display: grid;
        grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr);
        gap: 24px;
        align-items: start;
        margin-top: 24px;
    }

    .mcal-panel {
        background: #FFFFFF;
        border: 1px solid #E5E7EB;
        border-radius: 20px;
        padding: 24px;
    }

    .mcal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 24px;
        flex-wrap: wrap;
    }

    .mcal-month {
        font-size: 25px;
        font-weight: 800;
        color: #14243E;
        margin: 0;
        text-transform: capitalize;
    }

    .mcal-navigation {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .mcal-nav-button {
        width: 38px;
        height: 38px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #E5E7EB;
        border-radius: 10px;
        color: #14243E;
        background: #FFFFFF;
        text-decoration: none;
        font-size: 20px;
        transition: .2s;
    }

    .mcal-nav-button:hover {
        background: #FCE9DA;
        border-color: #E8BA98;
    }

    .mcal-today-button {
        padding: 10px 15px;
        border-radius: 10px;
        background: #FCE9DA;
        color: #98512E;
        font-size: 13px;
        font-weight: 800;
        text-decoration: none;
    }

    .mcal-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 7px;
    }

    .mcal-weekday {
        text-align: center;
        font-size: 13px;
        color: #64748B;
        font-weight: 800;
        padding: 10px 0;
    }

    .mcal-day {
        min-height: 90px;
        padding: 10px;
        border: 1px solid #E9EDF2;
        border-radius: 12px;
        background: #FAFBFC;
        color: #14243E;
        text-decoration: none;
        display: flex;
        flex-direction: column;
        gap: 7px;
        transition: .2s;
        box-sizing: border-box;
        overflow: hidden;
    }

    .mcal-day:hover {
        border-color: #E4AA7E;
        background: #FFF5EB;
    }

    .mcal-day-number {
        font-size: 15px;
        font-weight: 800;
    }

    .mcal-day.mcal-empty-day {
        background: #F8FAFC;
        border-color: transparent;
        opacity: .55;
    }

    .mcal-day.mcal-has-events {
        background: #FFF1E5;
        border-color: #F0CEB2;
    }

    .mcal-day.mcal-is-today {
        border: 2px solid #D88B55;
    }

    .mcal-day.mcal-selected {
        background: #14243E;
        border-color: #14243E;
        color: #FFFFFF;
    }

    .mcal-event-label {
        font-size: 10px;
        font-weight: 700;
        color: #98512E;
        background: #F9DFC9;
        padding: 4px 6px;
        border-radius: 5px;
        overflow: hidden;
        white-space: nowrap;
        text-overflow: ellipsis;
    }

    .mcal-event-label.draft {
        color: #946600;
        background: #FFF0BD;
    }

    .mcal-event-label.scheduled {
        color: #315B93;
        background: #DFEBFF;
    }

    .mcal-event-label.closed,
    .mcal-event-label.cancelled {
        color: #64748B;
        background: #E5E7EB;
    }

    .mcal-more {
        font-size: 10px;
        font-weight: 700;
    }

    .mcal-legend {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 18px;
        margin-top: 22px;
    }

    .mcal-legend-item {
        display: flex;
        align-items: center;
        gap: 7px;
        color: #64748B;
        font-size: 12px;
    }

    .mcal-dot {
        width: 11px;
        height: 11px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }

    .mcal-dot.event {
        background: #E6A675;
    }

    .mcal-dot.draft {
        background: #EAC45D;
    }

    .mcal-dot.today {
        background: #FFFFFF;
        border: 2px solid #D88B55;
    }

    .mcal-dot.selected {
        background: #14243E;
    }

    /* ========================================
       PANEL DE EVENTOS DEL DÍA
    ======================================== */

    .mcal-details-title {
        font-size: 21px;
        color: #14243E;
        font-weight: 800;
        margin: 0 0 8px;
    }

    .mcal-details-date {
        font-size: 14px;
        color: #64748B;
        margin-bottom: 18px;
        text-transform: capitalize;
    }

    .mcal-event-count {
        background: #F1F5F9;
        border-radius: 10px;
        padding: 12px;
        color: #475569;
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 18px;
    }

    .mcal-event-card {
        border: 1px solid #E5E7EB;
        border-radius: 15px;
        padding: 17px;
        margin-bottom: 15px;
        background: #FFFFFF;
    }

    .mcal-event-card:last-child {
        margin-bottom: 0;
    }

    .mcal-event-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 10px;
        flex-wrap: wrap;
    }

    .mcal-event-title {
        font-size: 16px;
        font-weight: 800;
        color: #14243E;
        margin: 0;
    }

    .mcal-event-type {
        color: #B46A40;
        font-size: 12px;
        font-weight: 700;
        margin-top: 7px;
    }

    .mcal-event-description {
        font-size: 13px;
        color: #475569;
        line-height: 1.7;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        margin: 15px 0;
    }

    .mcal-event-info {
        background: #FBF6F0;
        border-radius: 10px;
        padding: 12px;
        color: #98512E;
        font-size: 13px;
        line-height: 1.7;
    }

    .mcal-info-row {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        margin-bottom: 9px;
    }

    .mcal-info-row:last-child {
        margin-bottom: 0;
    }

    .mcal-info-row svg {
        flex-shrink: 0;
        margin-top: 3px;
    }

    .mcal-created {
        color: #687386;
        font-size: 11px;
        margin: 14px 0;
    }

    .mcal-no-events {
        text-align: center;
        padding: 35px 15px;
        border: 1px dashed #CBD5E1;
        border-radius: 15px;
        background: #F8FAFC;
    }

    .mcal-no-events h3 {
        font-size: 16px;
        color: #14243E;
        margin: 15px 0 8px;
    }

    .mcal-no-events p {
        font-size: 13px;
        color: #64748B;
        line-height: 1.6;
    }

    /* ========================================
       DISEÑO RESPONSIVO
    ======================================== */

    @media (max-width: 1250px) {

        .mcal-layout {
            grid-template-columns: 1fr;
        }

    }

    @media (max-width: 650px) {

        .mcal-panel {
            padding: 12px;
        }

        .mcal-month {
            font-size: 19px;
        }

        .mcal-grid {
            gap: 3px;
        }

        .mcal-day {
            min-height: 55px;
            padding: 5px;
            border-radius: 7px;
            gap: 3px;
        }

        .mcal-day-number {
            font-size: 12px;
        }

        .mcal-weekday {
            font-size: 10px;
        }

        .mcal-event-label {
            font-size: 8px;
            padding: 2px 3px;
        }

        .mcal-more {
            font-size: 8px;
        }

        .mcal-legend {
            gap: 10px;
        }

    }

</style>


{{-- ENCABEZADO GENERAL --}}

<div class="mc-head">

    <div>

        <h1>{{ $label }}</h1>

        <p>
            @if($module === 'avisos')

                Publica avisos importantes para las familias.

            @elseif($module === 'calendario')

                Organiza actividades, reuniones y eventos.

            @else

                Envía comunicaciones a los padres y tutores.

            @endif
        </p>

    </div>

    <a class="mc-btn"
       href="{{ route('teacher.communications.create', [
           'module' => $module
       ]) }}">

        @if($module === 'avisos')

            + Crear aviso

        @elseif($module === 'calendario')

            + Crear evento

        @else

            + Nuevo mensaje

        @endif

    </a>

</div>

@include('partials.flash')


{{-- ========================================
     CALENDARIO MENSUAL
======================================== --}}

@if($module === 'calendario' && ($archive ?? 'active') === 'archived')

    @include('shared.archived-events', [
        'historyRole' => 'teacher'
    ])

@elseif($module === 'calendario')

    @php

        $previousMonth = $calendarDate
            ->copy()
            ->subMonth()
            ->format('Y-m');

        $nextMonth = $calendarDate
            ->copy()
            ->addMonth()
            ->format('Y-m');

        $currentMonth = $calendarDate->format('Y-m');

        $monthTitle = $calendarDate
            ->copy()
            ->locale('es')
            ->translatedFormat('F Y');

        $firstDay = $calendarDate
            ->copy()
            ->startOfMonth();

        $offset = $firstDay->dayOfWeekIso - 1;

        $daysInMonth = $calendarDate->daysInMonth;

        $totalCells = (int) ceil(
            ($offset + $daysInMonth) / 7
        ) * 7;

        $selectedEvents = collect(
            $eventsByDate[$selectedDate] ?? []
        );

        $selectedDay = \Illuminate\Support\Carbon::parse(
            $selectedDate,
            $timezone
        );

        $statusLabels = [
            'DRAFT' => 'Borrador',
            'PUBLISHED' => 'Publicado',
            'SCHEDULED' => 'Programado',
            'CLOSED' => 'Cerrado',
            'CANCELLED' => 'Cancelado'
        ];

        $eventTypes = [
            'MEETING' => 'Reunión',
            'ACTIVITY' => 'Actividad',
            'REMINDER' => 'Recordatorio',
            'SUBMISSION' => 'Entrega'
        ];

    @endphp


    <div class="mcal-layout">


        {{-- PANEL IZQUIERDO: CALENDARIO --}}

        <section class="mcal-panel">

            <div class="mcal-header">

                <h2 class="mcal-month">
                    {{ $monthTitle }}
                </h2>

                <div class="mcal-navigation">

                    {{-- MES ANTERIOR --}}

                    <a class="mcal-nav-button"
                       title="Mes anterior"
                       aria-label="Mes anterior"
                       href="{{ route(
                           'teacher.communications.index',
                           [
                               'module' => 'calendario',
                               'month' => $previousMonth
                           ]
                       ) }}">

                        &#8249;

                    </a>


                    {{-- REGRESAR A HOY --}}

                    <a class="mcal-today-button"
                       href="{{ route(
                           'teacher.communications.index',
                           [
                               'module' => 'calendario',
                               'month' => $today->format('Y-m'),
                               'day' => $today->format('Y-m-d')
                           ]
                       ) }}">

                        Hoy

                    </a>


                    {{-- MES SIGUIENTE --}}

                    <a class="mcal-nav-button"
                       title="Mes siguiente"
                       aria-label="Mes siguiente"
                       href="{{ route(
                           'teacher.communications.index',
                           [
                               'module' => 'calendario',
                               'month' => $nextMonth
                           ]
                       ) }}">

                        &#8250;

                    </a>

                </div>

            </div>


            {{-- DÍAS DE LA SEMANA --}}

            <div class="mcal-grid">

                @foreach([
                    'Lun',
                    'Mar',
                    'Mié',
                    'Jue',
                    'Vie',
                    'Sáb',
                    'Dom'
                ] as $weekday)

                    <div class="mcal-weekday">
                        {{ $weekday }}
                    </div>

                @endforeach


                {{-- GENERAR DÍAS DEL MES --}}

                @for($i = 0; $i < $totalCells; $i++)

                    @php
                        $dayNumber = $i - $offset + 1;
                    @endphp

                    @if(
                        $dayNumber < 1 ||
                        $dayNumber > $daysInMonth
                    )

                        <div class="mcal-day mcal-empty-day">
                        </div>

                    @else

                        @php

                            $date = $calendarDate
                                ->copy()
                                ->day($dayNumber);

                            $dateKey = $date->format('Y-m-d');

                            $dayEvents = collect(
                                $eventsByDate[$dateKey] ?? []
                            );

                            $hasEvents = $dayEvents->isNotEmpty();

                            $isToday =
                                $dateKey === $today->format('Y-m-d');

                            $isSelected =
                                $dateKey === $selectedDate;

                        @endphp

                        <a
                            @class([
                                'mcal-day',
                                'mcal-has-events' => $hasEvents,
                                'mcal-is-today' => $isToday,
                                'mcal-selected' => $isSelected
                            ])

                            href="{{ route(
                                'teacher.communications.index',
                                [
                                    'module' => 'calendario',
                                    'month' => $currentMonth,
                                    'day' => $dateKey
                                ]
                            ) }}"

                            title="{{ $date->format('d/m/Y') }}:
                                {{ $dayEvents->count() }} evento(s)"

                            @if($isSelected)
                                aria-current="date"
                            @endif
                        >

                            <span class="mcal-day-number">
                                {{ $dayNumber }}
                            </span>


                            {{-- EVENTOS DEL DÍA --}}

                            @foreach($dayEvents->take(2) as $event)

                                <span class="mcal-event-label
                                    {{ strtolower(
                                        $event->publication_status
                                    ) }}">

                                    {{ $event->title }}

                                </span>

                            @endforeach


                            {{-- EVENTOS ADICIONALES --}}

                            @if($dayEvents->count() > 2)

                                <span class="mcal-more">

                                    +{{ $dayEvents->count() - 2 }} más

                                </span>

                            @endif

                        </a>

                    @endif

                @endfor

            </div>


            {{-- LEYENDA DEL CALENDARIO --}}

            <div class="mcal-legend">

                <div class="mcal-legend-item">

                    <span class="mcal-dot event"></span>

                    Fecha con eventos

                </div>

                <div class="mcal-legend-item">

                    <span class="mcal-dot draft"></span>

                    Borrador

                </div>

                <div class="mcal-legend-item">

                    <span class="mcal-dot today"></span>

                    Hoy

                </div>

                <div class="mcal-legend-item">

                    <span class="mcal-dot selected"></span>

                    Fecha seleccionada

                </div>

            </div>

        </section>


        {{-- PANEL DERECHO: EVENTOS DEL DÍA --}}

        <section class="mcal-panel">

            <h2 class="mcal-details-title">

                Eventos del día

            </h2>

            <div class="mcal-details-date">

                {{
                    $selectedDay
                        ->copy()
                        ->locale('es')
                        ->translatedFormat('l, j \d\e F \d\e Y')
                }}

            </div>

            <div class="mcal-event-count">

                {{ $selectedEvents->count() }}

                {{ $selectedEvents->count() === 1
                    ? 'evento registrado'
                    : 'eventos registrados'
                }}

            </div>


            @forelse($selectedEvents as $item)

                <article class="mcal-event-card">

                    <div class="mcal-event-header">

                        <h3 class="mcal-event-title">

                            {{ $item->title }}

                        </h3>

                        <span class="mc-pill
                            {{ strtolower(
                                $item->publication_status
                            ) }}">

                            {{
                                $statusLabels[
                                    $item->publication_status
                                ] ?? $item->publication_status
                            }}

                        </span>

                    </div>


                    {{-- TIPO DE EVENTO --}}

                    <div class="mcal-event-type">

                        {{
                            $eventTypes[$item->event_type]
                            ?? $item->event_type
                        }}

                    </div>


                    {{-- DESCRIPCIÓN --}}

                    <p class="mcal-event-description">{{ $item->description }}</p>


                    {{-- INFORMACIÓN DEL EVENTO --}}

                    <div class="mcal-event-info">


                        {{-- INICIO --}}

                        <div class="mcal-info-row">

                            <svg width="16"
                                 height="16"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.8"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">

                                <circle cx="12"
                                        cy="12"
                                        r="9"/>

                                <path d="M12 7v5l3 2"/>

                            </svg>

                            <div>

                                <strong>Inicio:</strong>

                                {{
                                    \Illuminate\Support\Carbon::parse(
                                        $item->starts_at
                                    )->setTimezone($timezone)
                                     ->format('d/m/Y h:i A')
                                }}

                            </div>

                        </div>


                        {{-- FINALIZACIÓN --}}

                        @if($item->ends_at)

                            <div class="mcal-info-row">

                                <svg width="16"
                                     height="16"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.8"
                                     stroke-linecap="round"
                                     stroke-linejoin="round">

                                    <circle cx="12"
                                            cy="12"
                                            r="9"/>

                                    <path d="M12 7v5l3 2"/>

                                </svg>

                                <div>

                                    <strong>Finalización:</strong>

                                    {{
                                        \Illuminate\Support\Carbon::parse(
                                            $item->ends_at
                                        )->setTimezone($timezone)
                                         ->format('d/m/Y h:i A')
                                    }}

                                </div>

                            </div>

                        @endif


                        {{-- LUGAR --}}

                        @if($item->location)

                            <div class="mcal-info-row">

                                <svg width="16"
                                     height="16"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.8"
                                     stroke-linecap="round"
                                     stroke-linejoin="round">

                                    <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/>

                                    <circle cx="12"
                                            cy="10"
                                            r="2.5"/>

                                </svg>

                                <div>

                                    <strong>Lugar:</strong>

                                    {{ $item->location }}

                                </div>

                            </div>

                        @endif

                    </div>


                    {{-- FECHA DE CREACIÓN --}}

                    <p class="mcal-created">

                        Creado el

                        {{
                            \Illuminate\Support\Carbon::parse(
                                $item->created_at
                            )->setTimezone($timezone)
                             ->format('d/m/Y h:i A')
                        }}

                    </p>


                    {{-- EDITAR BORRADOR --}}

                    @if($item->publication_status === 'DRAFT')

                        <a class="mc-btn"
                           href="{{ route(
                               'teacher.communications.edit',
                               [
                                   'module' => 'calendario',
                                   'id' => $item->id
                               ]
                           ) }}">

                            Editar / publicar

                        </a>

                    @endif

                @include('teacher.communications.archive-actions')
</article>

            @empty

                <div class="mcal-no-events">

                    <svg width="55"
                         height="55"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="#D88B55"
                         stroke-width="1.4"
                         stroke-linecap="round"
                         stroke-linejoin="round">

                        <rect x="3"
                              y="5"
                              width="18"
                              height="16"
                              rx="3"/>

                        <path d="M16 3v4M8 3v4M3 10h18"/>

                        <path d="M9 15h6"/>

                    </svg>

                    <h3>

                        No hay eventos programados

                    </h3>

                    <p>

                        No tienes eventos registrados para
                        esta fecha. Puedes seleccionar otro día
                        o crear una nueva actividad.

                    </p>

                    <a class="mc-btn"
                       href="{{ route(
                           'teacher.communications.create',
                           ['module' => 'calendario']
                       ) }}">

                        + Crear evento

                    </a>

                </div>

            @endforelse

        </section>

    </div>


{{-- ========================================
     AVISOS Y MENSAJES
     CONSERVAR DISEÑO ORIGINAL
======================================== --}}

@else

    @forelse($items as $item)

        <article class="mc-card">

            <div class="mc-head">

                <h3>{{ $item->title }}</h3>

                <span class="mc-pill
                    {{ strtolower($item->publication_status) }}">

                    {{
                        [
                            'DRAFT' => 'Borrador',
                            'PUBLISHED' => 'Publicado',
                            'SCHEDULED' => 'Programado',
                            'CLOSED' => 'Cerrado',
                            'CANCELLED' => 'Cancelado'
                        ][$item->publication_status]
                        ?? $item->publication_status
                    }}

                </span>

            </div>

            <p class="mc-description">{{ $item->{$body} }}</p>

            <p style="font-size: 13px; color: #687386;">

                Creado el

                {{
                    \Illuminate\Support\Carbon::parse(
                        $item->created_at
                    )->setTimezone($timezone)
                     ->format('d/m/Y h:i A')
                }}

            </p>

            @if($item->publication_status === 'DRAFT')

                <a class="mc-btn"
                   href="{{ route(
                       'teacher.communications.edit',
                       [
                           'module' => $module,
                           'id' => $item->id
                       ]
                   ) }}">

                    Editar / publicar

                </a>

            @endif

        @include('teacher.communications.archive-actions')
</article>

    @empty

        <div class="mc-card mc-empty">

            <svg width="65"
                 height="65"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="#b85d38"
                 stroke-width="1.4"
                 stroke-linecap="round"
                 stroke-linejoin="round">

                <rect x="3"
                      y="4"
                      width="18"
                      height="16"
                      rx="3"/>

                <path d="M3 8l9 6 9-6"/>

            </svg>

            <h3>{{ ($archive ?? "active") === "archived" ? "No tienes publicaciones archivadas" : "Todavía no tienes publicaciones" }}</h3>

            <p>

                Crea tu primera comunicación para mantener
                informadas a las familias.

            </p>

            <a class="mc-btn"
               href="{{ route(
                   'teacher.communications.create',
                   ['module' => $module]
               ) }}">

                Comenzar

            </a>

        </div>

    @endforelse

    {{ $items->links() }}

@endif

@endsection