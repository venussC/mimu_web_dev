
@extends('layouts.admin')

@section('title', 'Seguimiento diario | MIMU')

@section('page')

<style>

    .tr-header {
        margin-bottom: 26px;
        border-left: 4px solid #14243e;
        padding-left: 16px;
    }

    .tr-header h1 {
        color: #14243e;
        margin: 0 0 6px;
    }

    .tr-header p {
        color: #77808c;
        margin: 0;
    }

    .tr-summary {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .tr-stat {
        background: white;
        border: 1px solid #e8e8e8;
        border-radius: 18px;
        padding: 22px;
    }

    .tr-stat-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    .tr-stat-icon {
        width: 46px;
        height: 46px;
        border-radius: 13px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .tr-stat-icon svg {
        width: 24px;
        height: 24px;
    }

    .tr-stat-number {
        font-size: 32px;
        font-weight: 800;
        color: #14243e;
    }

    .tr-stat h3 {
        margin: 0 0 5px;
        color: #14243e;
        font-size: 17px;
    }

    .tr-stat p {
        margin: 0;
        color: #808792;
        font-size: 13px;
    }

    .tr-green {
        background: #e4f3e9;
        color: #397650;
    }

    .tr-red {
        background: #fbe8e7;
        color: #b94b4b;
    }

    .tr-yellow {
        background: #fff0d7;
        color: #a47725;
    }

    .tr-gray {
        background: #eaf0f6;
        color: #60738a;
    }

    .tr-panel {
        background: #ffffff;
        border: 1px solid #e7e7e7;
        border-radius: 18px;
        padding: 22px;
        margin-bottom: 22px;
    }

    .tr-panel h3 {
        color: #14243e;
        margin: 0 0 16px;
    }

    .tr-filters {
        display: grid;
        grid-template-columns: 1fr 1.3fr 1.5fr auto;
        gap: 15px;
        align-items: end;
    }

    .tr-field label {
        display: block;
        font-size: 13px;
        color: #687386;
        margin-bottom: 7px;
    }

    .tr-field input,
    .tr-field select {
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
        border: 1px solid #dedede;
        border-radius: 9px;
        padding: 11px 12px;
        background: white;
        color: #14243e;
        font: inherit;
        font-size: 14px;
    }

    .tr-buttons {
        display: flex;
        gap: 8px;
    }

    .tr-btn {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        border: 0;
        border-radius: 10px;
        padding: 12px 18px;
        background: #ff9b71;
        color: white;
        font-weight: 700;
        font-size: 14px;
        text-decoration: none;
        cursor: pointer;
    }

    .tr-btn-secondary {
        background: #f0f0ed;
        color: #14243e;
    }

    .tr-info {
        padding: 13px 16px;
        background: #fff2e8;
        border-radius: 10px;
        color: #a65e38;
        font-size: 14px;
        margin-bottom: 22px;
    }

    .tr-table-wrap {
        overflow-x: auto;
    }

    .tr-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
        min-width: 1050px;
    }

    .tr-table th {
        background: #ffd4b9;
        color: #14243e;
        padding: 15px 12px;
        text-align: left;
        font-weight: 700;
    }

    .tr-table th:first-child {
        border-radius: 12px 0 0 0;
    }

    .tr-table th:last-child {
        border-radius: 0 12px 0 0;
    }

    .tr-table td {
        padding: 17px 12px;
        border-bottom: 1px solid #eeeeee;
        color: #354052;
        vertical-align: top;
    }

    .tr-table tbody tr:hover {
        background: #fffcf8;
    }

    .tr-pill {
        display: inline-block;
        border-radius: 20px;
        padding: 6px 11px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .tr-student {
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 700;
        color: #14243e;
    }

    .tr-avatar {
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        background: #ffeadc;
        color: #b66b42;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        font-weight: 800;
    }

    .tr-note {
        max-width: 280px;
        min-width: 160px;
        line-height: 1.6;
        overflow-wrap: anywhere;
        white-space: pre-wrap;
    }

    .tr-muted {
        color: #9299a3;
        font-size: 13px;
    }

    .tr-table-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 18px;
    }

    .tr-table-header h3 {
        margin: 0 0 5px;
    }

    .tr-empty {
        text-align: center;
        padding: 55px 20px;
        color: #7c8591;
    }

    .tr-empty svg {
        width: 55px;
        height: 55px;
        color: #d58b60;
        margin-bottom: 14px;
    }

    .tr-empty h3 {
        color: #14243e;
    }

    @media (max-width: 1100px) {

        .tr-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .tr-filters {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

    }

    @media (max-width: 600px) {

        .tr-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .tr-stat {
            padding: 15px;
        }

        .tr-stat-number {
            font-size: 25px;
        }

        .tr-filters {
            grid-template-columns: 1fr;
        }

        .tr-panel {
            padding: 15px;
        }

    }

</style>

@php

    $attendanceLabels = [
        'PRESENT' => 'Presente',
        'ABSENT' => 'Ausente',
        'LATE' => 'Tardanza'
    ];

    $attendanceColors = [
        'PRESENT' => 'tr-green',
        'ABSENT' => 'tr-red',
        'LATE' => 'tr-yellow'
    ];

    $mealLabels = [
        'GOOD' => 'Comió bien',
        'FAIR' => 'Comió poco',
        'DID_NOT_EAT' => 'No comió'
    ];

    $mealColors = [
        'GOOD' => 'tr-green',
        'FAIR' => 'tr-yellow',
        'DID_NOT_EAT' => 'tr-red'
    ];

    $moodLabels = [
        'HAPPY' => 'Feliz',
        'CHEERFUL' => 'Alegre',
        'SAD' => 'Triste',
        'ANGRY' => 'Enojado'
    ];

    $moodColors = [
        'HAPPY' => 'tr-green',
        'CHEERFUL' => 'tr-green',
        'SAD' => 'tr-gray',
        'ANGRY' => 'tr-red'
    ];

@endphp

<div class="tr-header">

    <h1>Seguimiento diario</h1>

    <p>
        Supervisa la asistencia y el bienestar de los
        estudiantes de toda la institución.
    </p>

</div>

@include('partials.flash')

<div class="tr-summary">

    {{-- PRESENTES --}}

    <div class="tr-stat">

        <div class="tr-stat-top">

            <div class="tr-stat-icon tr-green">

                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     stroke-linecap="round"
                     stroke-linejoin="round">

                    <circle cx="9" cy="7" r="4"/>

                    <path d="M2 21v-2a7 7 0 0 1 14 0v2"/>

                    <path d="m16 11 2 2 4-4"/>

                </svg>

            </div>

            <span class="tr-stat-number">
                {{ $present }}
            </span>

        </div>

        <h3>Presentes</h3>

        <p>Estudiantes que asistieron.</p>

    </div>

    {{-- AUSENTES --}}

    <div class="tr-stat">

        <div class="tr-stat-top">

            <div class="tr-stat-icon tr-red">

                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     stroke-linecap="round"
                     stroke-linejoin="round">

                    <circle cx="9" cy="7" r="4"/>

                    <path d="M2 21v-2a7 7 0 0 1 14 0v2"/>

                    <path d="m17 9 5 5m0-5-5 5"/>

                </svg>

            </div>

            <span class="tr-stat-number">
                {{ $absent }}
            </span>

        </div>

        <h3>Ausentes</h3>

        <p>Estudiantes que no asistieron.</p>

    </div>

    {{-- TARDANZAS --}}

    <div class="tr-stat">

        <div class="tr-stat-top">

            <div class="tr-stat-icon tr-yellow">

                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     stroke-linecap="round">

                    <circle cx="12" cy="12" r="9"/>

                    <path d="M12 7v5l4 2"/>

                </svg>

            </div>

            <span class="tr-stat-number">
                {{ $late }}
            </span>

        </div>

        <h3>Tardanzas</h3>

        <p>Estudiantes que llegaron tarde.</p>

    </div>

    {{-- SIN REGISTRAR --}}

    <div class="tr-stat">

        <div class="tr-stat-top">

            <div class="tr-stat-icon tr-gray">

                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     stroke-linecap="round"
                     stroke-linejoin="round">

                    <rect x="5" y="4"
                          width="14" height="17" rx="2"/>

                    <path d="M9 4V2h6v2"/>

                    <path d="M9 10h6M9 14h6M9 18h4"/>

                </svg>

            </div>

            <span class="tr-stat-number">
                {{ $pending }}
            </span>

        </div>

        <h3>Sin registrar</h3>

        <p>Asistencia pendiente de registro.</p>

    </div>

</div>

{{-- FILTROS --}}

<div class="tr-panel">

    <h3>Filtrar registros</h3>

    <form method="GET"
          action="{{ route('admin.tracking.index') }}"
          class="tr-filters">

        <div class="tr-field">

            <label for="date">Fecha</label>

            <input type="date"
                   id="date"
                   name="date"
                   value="{{ $date }}"
                   max="{{ $today }}"
                   required>

        </div>

        <div class="tr-field">

            <label for="group">Grupo</label>

            <select name="group" id="group">

                <option value="">
                    Todos los grupos
                </option>

                @foreach($groups as $group)

                    <option value="{{ $group->id }}"
                        @selected($groupId === $group->id)>

                        {{ $group->grade_name }}
                        {{ $group->name }}

                    </option>

                @endforeach

            </select>

        </div>

        <div class="tr-field">

            <label for="search">Buscar estudiante</label>

            <input type="text"
                   id="search"
                   name="search"
                   value="{{ $search }}"
                   placeholder="Nombre o apellido">

        </div>

        <div class="tr-buttons">

            <button type="submit" class="tr-btn">
                Consultar
            </button>

            <a href="{{ route('admin.tracking.index') }}"
               class="tr-btn tr-btn-secondary">

                Limpiar

            </a>

        </div>

    </form>

</div>

{{-- INFORMACIÓN DE SEGUIMIENTO --}}

@if($pendingTracking > 0)

    <div class="tr-info">

        <strong>Seguimiento diario:</strong>

        {{ $pendingTracking }}

        {{ $pendingTracking === 1
            ? 'estudiante todavía no tiene'
            : 'estudiantes todavía no tienen' }}

        registro de seguimiento para la fecha seleccionada.

    </div>

@endif

{{-- TABLA DE ESTUDIANTES --}}

<div class="tr-panel">

    <div class="tr-table-header">

        <div>

            <h3>Registros de estudiantes</h3>

            <span class="tr-muted">

                {{
                    \Illuminate\Support\Carbon::parse($date)
                        ->locale('es')
                        ->translatedFormat('l, d \d\e F \d\e Y')
                }}

            </span>

        </div>

        <span class="tr-muted">

            {{ $total }}

            {{ $total === 1
                ? 'estudiante encontrado'
                : 'estudiantes encontrados' }}

        </span>

    </div>

    @if($records->isNotEmpty())

        <div class="tr-table-wrap">

            <table class="tr-table">

                <thead>

                    <tr>

                        <th>Estudiante</th>

                        <th>Grupo</th>

                        <th>Asistencia</th>

                        <th>Alimentación</th>

                        <th>Estado de ánimo</th>

                        <th>Observaciones</th>

                        <th>Registrado por</th>

                    </tr>

                </thead>

                <tbody>

                    @foreach($records as $record)

                        <tr>

                            {{-- ESTUDIANTE --}}

                            <td>

                                <div class="tr-student">

                                    <div class="tr-avatar">

                                        {{
                                            mb_strtoupper(
                                                mb_substr(
                                                    $record->student_name,
                                                    0,
                                                    1
                                                )
                                            )
                                        }}

                                    </div>

                                    <span>

                                        {{ $record->student_name }}

                                        {{ $record->student_last_name }}

                                    </span>

                                </div>

                            </td>

                            {{-- GRUPO --}}

                            <td>

                                {{ $record->grade_name }}

                                {{ $record->group_name }}

                            </td>

                            {{-- ASISTENCIA --}}

                            <td>

                                <span class="tr-pill {{
                                    $attendanceColors[
                                        $record->attendance_status
                                    ] ?? 'tr-gray'
                                }}">

                                    {{
                                        $attendanceLabels[
                                            $record->attendance_status
                                        ] ?? 'Sin registrar'
                                    }}

                                </span>

                            </td>

                            {{-- ALIMENTACIÓN --}}

                            <td>

                                @if($record->meal_status)

                                    <span class="tr-pill {{
                                        $mealColors[
                                            $record->meal_status
                                        ] ?? 'tr-gray'
                                    }}">

                                        {{
                                            $mealLabels[
                                                $record->meal_status
                                            ] ?? $record->meal_status
                                        }}

                                    </span>

                                @elseif($record->attendance_status === 'ABSENT')

                                    <span class="tr-muted">
                                        No aplica
                                    </span>

                                @else

                                    <span class="tr-muted">
                                        Sin registrar
                                    </span>

                                @endif

                            </td>

                            {{-- ESTADO DE ÁNIMO --}}

                            <td>

                                @if($record->mood_status)

                                    <span class="tr-pill {{
                                        $moodColors[
                                            $record->mood_status
                                        ] ?? 'tr-gray'
                                    }}">

                                        {{
                                            $moodLabels[
                                                $record->mood_status
                                            ] ?? $record->mood_status
                                        }}

                                    </span>

                                @elseif($record->attendance_status === 'ABSENT')

                                    <span class="tr-muted">
                                        No aplica
                                    </span>

                                @else

                                    <span class="tr-muted">
                                        Sin registrar
                                    </span>

                                @endif

                            </td>

                            {{-- OBSERVACIONES --}}

                            <td>

                                @if($record->attendance_notes)

                                    <div class="tr-note"><strong>Asistencia:</strong> {{ $record->attendance_notes }}</div>

                                @endif

                                @if($record->tracking_notes)

                                    <div class="tr-note"><strong>Seguimiento:</strong> {{ $record->tracking_notes }}</div>

                                @endif

                                @if(!$record->attendance_notes &&
                                    !$record->tracking_notes)

                                    <span class="tr-muted">
                                        Sin observaciones
                                    </span>

                                @endif

                            </td>

                            {{-- DOCENTE RESPONSABLE --}}

                            <td>

                                @if($record->attendance_teacher_name)

                                    <div>

                                        <span class="tr-muted">
                                            Asistencia:
                                        </span>

                                        <div>

                                            {{ $record->attendance_teacher_name }}

                                            {{ $record->attendance_teacher_last_name }}

                                        </div>

                                    </div>

                                @endif

                                @if($record->tracking_teacher_name)

                                    <div style="margin-top: 6px;">

                                        <span class="tr-muted">
                                            Seguimiento:
                                        </span>

                                        <div>

                                            {{ $record->tracking_teacher_name }}

                                            {{ $record->tracking_teacher_last_name }}

                                        </div>

                                    </div>

                                @endif

                                @if(!$record->attendance_teacher_name &&
                                    !$record->tracking_teacher_name)

                                    <span class="tr-muted">
                                        Pendiente
                                    </span>

                                @endif

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    @else

        <div class="tr-empty">

            <svg viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.5"
                 stroke-linecap="round"
                 stroke-linejoin="round">

                <rect x="4" y="5"
                      width="16" height="16" rx="3"/>

                <path d="M8 3v4M16 3v4M4 10h16"/>

                <path d="M9 15h6"/>

            </svg>

            <h3>No se encontraron estudiantes</h3>

            <p>

                Intenta seleccionar otra fecha,
                cambiar el grupo o modificar la búsqueda.

            </p>

            <a class="tr-btn"
               href="{{ route('admin.tracking.index') }}">

                Ver todos los estudiantes

            </a>

        </div>

    @endif

</div>

@endsection
