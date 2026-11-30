@extends('layouts.teacher')

@section('title', 'Seguimiento diario · MIMU')

@section('page')

<style>

    .tracking-filter {
        margin-bottom: 24px;
    }

    .tracking-filter label {
        display: block;
        color: #15243f;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .tracking-filter select {
        width: 100%;
        max-width: 380px;
        background: #fff;
        color: #15243f;
        border: 1px solid #eae7e2;
        border-radius: 12px;
        padding: 12px 14px;
        font: inherit;
    }

    .tracking-card {
        background: #fff;
        border: 1px solid #eae7e2;
        border-radius: 18px;
        padding: 24px;
        margin-bottom: 20px;
        scroll-margin-top: 24px;
    }

    .tracking-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .tracking-student {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .tracking-avatar {
        width: 48px;
        height: 48px;
        background: #ffeadc;
        color: #b85d38;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        font-weight: 800;
    }

    .tracking-student h3 {
        color: #15243f;
        margin: 0 0 5px;
    }

    .tracking-student p {
        color: #777;
        margin: 0;
        font-size: .85rem;
    }

    .tracking-fields {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 20px;
        padding-top: 20px;
        border-top: 1px solid #eee;
    }

    .tracking-field h4 {
        color: #15243f;
        font-size: .95rem;
        margin: 0 0 12px;
    }

    .tracking-options {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .tracking-option {
        position: relative;
        cursor: pointer;
    }

    .tracking-option input {
        position: absolute;
        opacity: 0;
        width: 1px;
        height: 1px;
    }

    .tracking-option span {
        display: block;
        background: #faf7f2;
        border: 1px solid #eae7e2;
        border-radius: 10px;
        padding: 10px 13px;
        color: #645a55;
        font-size: .82rem;
        font-weight: 600;
        transition: .2s ease;
    }

    .tracking-option input:checked + span {
        background: #ffeadc;
        border-color: #d88760;
        color: #a65330;
    }

    .tracking-option input:focus-visible + span {
        outline: 2px solid #15243f;
        outline-offset: 3px;
    }

    .tracking-option input:disabled + span {
        opacity: .45;
        cursor: not-allowed;
    }

    .tracking-mood {
        display: flex !important;
        flex-direction: column;
        align-items: center;
        gap: 5px;
        min-width: 58px;
    }

    .tracking-mood b {
        font-size: 1.5rem;
        font-weight: normal;
    }

    .tracking-mood small {
        font-size: .72rem;
    }

    .tracking-notes {
        margin-top: 22px;
    }

    .tracking-notes label {
        display: block;
        color: #15243f;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .tracking-notes textarea {
        width: 100%;
        min-height: 85px;
        background: #faf7f2;
        border: 1px solid #eae7e2;
        border-radius: 12px;
        padding: 12px;
        color: #15243f;
        font: inherit;
        resize: vertical;
    }

    .tracking-actions {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        margin: 20px 0;
    }

    .tracking-absent-note {
        background: #fff0e7;
        color: #a65330;
        padding: 12px;
        border-radius: 10px;
        margin-top: 16px;
        font-size: .85rem;
    }

    .tracking-absent-note[hidden],
    .tracking-field[hidden] {
        display: none !important;
    }

    .tracking-help {
        background: #fff0e7;
        border-radius: 12px;
        color: #a65330;
        padding: 14px;
        margin-bottom: 20px;
        font-size: .88rem;
    }

    @media (max-width: 1100px) {

        .tracking-fields {
            grid-template-columns: 1fr;
        }

    }

</style>

<div class="ttl">

    <h1>Seguimiento diario</h1>

    <p>{{ $todayLabel }}</p>

</div>

@include('partials.flash')

<div class="box tracking-filter">

    <form method="GET"
          action="{{ route('teacher.tracking.create') }}">

        <label for="group_id">
            Seleccionar grupo
        </label>

        <select name="group_id"
                id="group_id"
                onchange="this.form.submit()">

            @if ($groups->isEmpty())

                <option value="">
                    No tienes grupos asignados
                </option>

            @endif

            @foreach ($groups as $group)

                <option value="{{ $group->id }}"
                    @selected($selectedGroup === $group->id)>

                    {{ $group->name }}

                </option>

            @endforeach

        </select>

    </form>

</div>

@if ($students->isEmpty())

    <div class="box">

        <p class="mut">
            No hay estudiantes asignados a este grupo.
        </p>

    </div>

@else

    <div class="tracking-help">

        Registra la asistencia, alimentación y estado
        de ánimo de cada estudiante. Puedes agregar
        observaciones cuando sea necesario.

    </div>

    <form method="POST"
          action="{{ route('teacher.tracking.store') }}">

        @csrf

        <input type="hidden"
               name="group_id"
               value="{{ $selectedGroup }}">

        <input type="hidden"
               name="record_date"
               value="{{ $today }}">

        <div class="tracking-actions">

            <button class="btn alt"
                    type="button"
                    id="markAllPresent">

                Marcar a todo el grupo como presente

            </button>

        </div>

        @foreach ($students as $student)

            @php

                $id = $student->id;

                $savedAttendance = $attendance->get($id);

                $savedTracking = $tracking->get($id);

                $registered = $savedAttendance && $savedTracking;

            @endphp

            <div class="tracking-card"
                 id="student-{{ $id }}">

                <div class="tracking-header">

                    <div class="tracking-student">

                        <div class="tracking-avatar">

                            {{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}{{ mb_strtoupper(mb_substr($student->last_name, 0, 1)) }}

                        </div>

                        <div>

                            <h3>
                                {{ $student->name }}
                                {{ $student->last_name }}
                            </h3>

                            <p>
                                {{ $student->grade_name }}
                                {{ $student->group_name }}
                            </p>

                        </div>

                    </div>

                    @if ($registered)

                        <span class="pill ok">
                            Registrado
                        </span>

                    @else

                        <span class="pill no">
                            Pendiente
                        </span>

                    @endif

                </div>

                <div class="tracking-fields">

                    {{-- ASISTENCIA --}}

                    <div class="tracking-field">

                        <h4>Asistencia</h4>

                        <div class="tracking-options">

                            @foreach ($attendanceOptions as $value => $label)

                                <label class="tracking-option">

                                    <input type="radio"
                                           class="attendance-radio"
                                           name="attendance[{{ $id }}]"
                                           value="{{ $value }}"
                                           required
                                           @checked(old('attendance.'.$id, $savedAttendance->status ?? null) === $value)>

                                    <span>{{ $label }}</span>

                                </label>

                            @endforeach

                        </div>

                    </div>

                    {{-- ALIMENTACION --}}

                    <div class="tracking-field meal-field">

                        <h4>Alimentación</h4>

                        <div class="tracking-options">

                            @foreach ($mealOptions as $value => $label)

                                <label class="tracking-option">

                                    <input type="radio"
                                           name="meal[{{ $id }}]"
                                           value="{{ $value }}"
                                           @checked(old('meal.'.$id, $savedTracking->meal_status ?? null) === $value)>

                                    <span>{{ $label }}</span>

                                </label>

                            @endforeach

                        </div>

                    </div>

                    {{-- ESTADO DE ANIMO --}}

                    <div class="tracking-field mood-field">

                        <h4>Estado de ánimo</h4>

                        <div class="tracking-options">

                            @foreach ($moodOptions as $value => $mood)

                                <label class="tracking-option">

                                    <input type="radio"
                                           name="mood[{{ $id }}]"
                                           value="{{ $value }}"
                                           aria-label="{{ $mood['label'] }}"
                                           @checked(old('mood.'.$id, $savedTracking->mood_status ?? null) === $value)>

                                    <span class="tracking-mood">

                                        <b>{{ $mood['emoji'] }}</b>

                                        <small>
                                            {{ $mood['label'] }}
                                        </small>

                                    </span>

                                </label>

                            @endforeach

                        </div>

                    </div>

                </div>

                <div class="tracking-absent-note" hidden>

                    El estudiante está ausente.
                    No corresponde registrar alimentación
                    ni estado de ánimo.

                </div>

                {{-- OBSERVACIONES --}}

                <div class="tracking-notes">

                    <label for="notes-{{ $id }}">

                        Observaciones (opcional)

                    </label>

                    <textarea id="notes-{{ $id }}"
                              name="notes[{{ $id }}]"
                              maxlength="1000"
                              placeholder="Escribe alguna observación sobre el estudiante...">{{ old('notes.'.$id, $savedTracking->notes ?? '') }}</textarea>

                </div>

            </div>

        @endforeach

        <div class="tracking-actions">

            <button class="btn" type="submit">

                Guardar seguimiento del grupo

            </button>

            <a class="btn alt"
               href="{{ route('teacher.home') }}">

                Volver al inicio

            </a>

        </div>

    </form>

    <script>

        function updateTrackingCard(card) {

            const attendance = card.querySelector(
                '.attendance-radio:checked'
            );

            const absent =
                attendance?.value === 'ABSENT';

            const requiresDetails =
                attendance !== null && !absent;

            const fields = card.querySelectorAll(
                '.meal-field, .mood-field'
            );

            fields.forEach(function (field) {

                field.hidden = absent;

                field.querySelectorAll('input')
                    .forEach(function (input) {

                        input.disabled = absent;

                        input.required = requiresDetails;

                        if (absent) {
                            input.checked = false;
                        }

                    });

            });

            card.querySelector(
                '.tracking-absent-note'
            ).hidden = !absent;

        }

        document.querySelectorAll('.tracking-card')
            .forEach(function (card) {

                updateTrackingCard(card);

                card.querySelectorAll('.attendance-radio')
                    .forEach(function (radio) {

                        radio.addEventListener(
                            'change',
                            function () {
                                updateTrackingCard(card);
                            }
                        );

                    });

            });

        document.getElementById('markAllPresent')
            .addEventListener('click', function () {

                if (!confirm(
                    '¿Deseas marcar a todos los estudiantes del grupo como presentes?'
                )) {
                    return;
                }

                document.querySelectorAll(
                    '.attendance-radio[value="PRESENT"]'
                ).forEach(function (radio) {

                    radio.checked = true;

                    updateTrackingCard(
                        radio.closest('.tracking-card')
                    );

                });

            });

    </script>

@endif

@endsection