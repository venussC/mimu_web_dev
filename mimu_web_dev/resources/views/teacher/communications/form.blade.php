@extends('layouts.teacher')

@section('title', ($item ? 'Editar ' : 'Crear ') . $label . ' | MIMU')

@section('page')

@include('teacher.communications.styles')

@php
    $isEdit = !empty($item);

    $selectedTargets = old('targets', $selected ?? []);

    $singular = match($module) {
        'avisos' => 'aviso',
        'calendario' => 'evento',
        'mensajes' => 'mensaje',
        default => 'publicación'
    };

    $contentColumn = match($module) {
        'avisos' => 'message_body',
        'calendario' => 'description',
        'mensajes' => 'content'
    };
@endphp

<style>

    .mc-section-title {
        color: #263B59;
        font-size: 19px;
        font-weight: 800;
        margin: 0 0 8px;
    }

    .mc-help {
        color: #64748B;
        font-size: 13px;
        line-height: 1.6;
        margin-top: 6px;
    }

    .mc-form-section {
        margin-top: 28px;
        padding-top: 24px;
        border-top: 1px solid #E2E8F0;
    }

    .mc-target-title {
        color: #263B59;
        font-size: 15px;
        font-weight: 800;
        margin: 20px 0 12px;
    }

    .mc-target-option {
        display: flex !important;
        align-items: center;
        gap: 10px;
        padding: 14px;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        background: #FFFFFF;
        cursor: pointer;
        transition: all .2s ease;
    }

    .mc-target-option[hidden] {
        display: none !important;
    }

    .mc-target-option:hover {
        background: #FFF8F0;
        border-color: #F2D2AC;
    }

    .mc-target-option:has(input:checked) {
        background: #FFF3E5;
        border-color: #E89B45;
    }

    .mc-target-option input[type="checkbox"] {
        width: 18px;
        height: 18px;
        accent-color: #E89B45;
        flex-shrink: 0;
        margin: 0;
    }

    .mc-target-option span {
        color: #263B59;
        font-size: 14px;
        font-weight: 600;
    }

    .mc-student-info {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .mc-student-group {
        font-size: 12px !important;
        color: #64748B !important;
        font-weight: 400 !important;
    }

    .mc-selection-count {
        margin-top: 16px;
        padding: 12px 15px;
        background: #F1F5F9;
        color: #475569;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
    }

    .mc-filter-info {
        background: #F5F8FC;
        border: 1px solid #D5DFEC;
        border-radius: 10px;
        padding: 12px 15px;
        color: #475569;
        font-size: 13px;
        margin: 12px 0;
    }

    .mc-publish-options {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin-top: 20px;
    }

    .mc-publish-card {
        padding: 20px;
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }

    .mc-publish-card h3 {
        color: #263B59;
        font-size: 16px;
        font-weight: 800;
        margin: 0;
    }

    .mc-publish-card p {
        color: #64748B;
        font-size: 13px;
        line-height: 1.6;
        margin: 0;
        flex: 1;
    }

    .mc-publish-card.all-groups {
        background: #FFF8EF;
        border-color: #F2D2AC;
    }

    .mc-publish-card.selected-group {
        background: #F5F8FC;
        border-color: #D5DFEC;
    }

    .mc-publish-button {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        padding: 13px 16px;
        border: none;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 800;
        cursor: pointer;
        transition: all .2s ease;
    }

    .mc-publish-button:hover {
        opacity: .88;
    }

    .mc-publish-button:disabled {
        opacity: .45;
        cursor: not-allowed;
    }

    .mc-publish-all {
        background: #F4C58F;
        color: #263B59;
    }

    .mc-publish-selected {
        background: #263B59;
        color: #FFFFFF;
    }

    .mc-form-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 24px;
    }

    .mc-form-actions button {
        cursor: pointer;
    }

    .mc-field {
        margin-top: 20px;
    }

    .mc-error {
        color: #DC2626;
        font-size: 13px;
        margin-top: 6px;
    }

    .mc-no-students {
        padding: 20px;
        text-align: center;
        color: #64748B;
        background: #F8FAFC;
        border: 1px dashed #CBD5E1;
        border-radius: 12px;
        margin-top: 12px;
        font-size: 14px;
    }

    .mc-no-students[hidden] {
        display: none !important;
    }

    @media (max-width: 700px) {

        .mc-publish-options {
            grid-template-columns: 1fr;
        }

    }

</style>


{{-- ENCABEZADO --}}

<div class="mc-head">

    <div>

        <h1>
            {{ $isEdit ? 'Editar' : 'Crear nuevo' }}
            {{ $singular }}
        </h1>

        <p class="mc-description">
            Completa la información y selecciona
            cómo deseas compartirla con las familias.
        </p>

    </div>

    <a
        href="{{ route('teacher.communications.index', [
            'module' => $module
        ]) }}"
        class="mc-btn mc-secondary"
    >
        Volver
    </a>

</div>


@include('partials.flash')


{{-- FORMULARIO --}}

<div class="mc-card">

    <form
        id="communicationForm"
        method="POST"
        action="{{ $isEdit
            ? route('teacher.communications.update', [
                'module' => $module,
                'id' => $item->id
            ])
            : route('teacher.communications.store', [
                'module' => $module
            ])
        }}"
    >

        @csrf

        @if($isEdit)
            @method('PUT')
        @endif


        {{-- INFORMACIÓN GENERAL --}}

        <h2 class="mc-section-title">
            Información general
        </h2>

        <p class="mc-help">
            Ingresa los detalles del {{ $singular }}.
        </p>


        {{-- TÍTULO --}}

        <div class="mc-field">

            <label for="title">
                Título *
            </label>

            <input
                type="text"
                id="title"
                name="title"
                maxlength="200"
                placeholder="Escribe el título"
                value="{{ old('title', $item->title ?? '') }}"
                required
            >

            @error('title')
                <p class="mc-error">
                    {{ $message }}
                </p>
            @enderror

        </div>


        {{-- CONTENIDO --}}

        <div class="mc-field">

            <label for="body">

                {{ $module === 'calendario'
                    ? 'Descripción'
                    : 'Contenido'
                }} *

            </label>

            <textarea
                id="body"
                name="body"
                rows="6"
                maxlength="10000"
                placeholder="Escribe aquí la información..."
                required
            >{{ old('body', $item ? ($item->{$contentColumn} ?? '') : '') }}</textarea>

            @error('body')
                <p class="mc-error">
                    {{ $message }}
                </p>
            @enderror

        </div>


        {{-- CAMPOS DEL CALENDARIO --}}

        @if($module === 'calendario')

            <div class="mc-form-section">

                <h2 class="mc-section-title">
                    Detalles del evento
                </h2>

                <p class="mc-help">
                    Define el tipo de actividad,
                    la fecha, el horario y el lugar.
                </p>


                {{-- TIPO DE EVENTO --}}

                <div class="mc-field">

                    <label for="event_type">
                        Tipo de evento *
                    </label>

                    <select
                        id="event_type"
                        name="event_type"
                        required
                    >

                        <option value="">
                            Selecciona un tipo
                        </option>

                        @foreach([
                            'MEETING' => 'Reunión',
                            'ACTIVITY' => 'Actividad',
                            'REMINDER' => 'Recordatorio',
                            'SUBMISSION' => 'Entrega'
                        ] as $value => $text)

                            <option
                                value="{{ $value }}"
                                @selected(
                                    old(
                                        'event_type',
                                        $item->event_type ?? ''
                                    ) === $value
                                )
                            >
                                {{ $text }}
                            </option>

                        @endforeach

                    </select>

                    @error('event_type')
                        <p class="mc-error">
                            {{ $message }}
                        </p>
                    @enderror

                </div>


                {{-- FECHA DE INICIO --}}

                <div class="mc-field">

                    <label for="starts_at">
                        Fecha y hora de inicio *
                    </label>

                    <input
                        type="datetime-local"
                        id="starts_at"
                        name="starts_at"
                        value="{{ old(
                            'starts_at',
                            !empty($item->starts_at)
                                ? \Carbon\Carbon::parse(
                                    $item->starts_at
                                )->setTimezone($timezone)
                                 ->format('Y-m-d\TH:i')
                                : ''
                        ) }}"
                        required
                    >

                    @error('starts_at')
                        <p class="mc-error">
                            {{ $message }}
                        </p>
                    @enderror

                </div>


                {{-- FECHA DE FINALIZACIÓN --}}

                <div class="mc-field">

                    <label for="ends_at">
                        Fecha y hora de finalización
                    </label>

                    <input
                        type="datetime-local"
                        id="ends_at"
                        name="ends_at"
                        value="{{ old(
                            'ends_at',
                            !empty($item->ends_at)
                                ? \Carbon\Carbon::parse(
                                    $item->ends_at
                                )->setTimezone($timezone)
                                 ->format('Y-m-d\TH:i')
                                : ''
                        ) }}"
                    >

                    @error('ends_at')
                        <p class="mc-error">
                            {{ $message }}
                        </p>
                    @enderror

                </div>


                {{-- LUGAR --}}

                <div class="mc-field">

                    <label for="location">
                        Lugar
                    </label>

                    <input
                        type="text"
                        id="location"
                        name="location"
                        maxlength="250"
                        placeholder="Ejemplo: Aula de clases"
                        value="{{ old(
                            'location',
                            $item->location ?? ''
                        ) }}"
                    >

                    @error('location')
                        <p class="mc-error">
                            {{ $message }}
                        </p>
                    @enderror

                </div>

            </div>

        @endif


        {{-- DESTINATARIOS --}}

        <div class="mc-form-section">

            <h2 class="mc-section-title">
                Destinatarios
            </h2>

            <p class="mc-help">
                Selecciona los grupos o estudiantes
                a quienes deseas dirigir la publicación.
            </p>


            {{-- GRUPOS COMPLETOS --}}

            <h3 class="mc-target-title">
                Mis grupos
            </h3>

            <div class="mc-targets">

                @forelse($groups as $group)

                    @php
                        $target = 'GROUP:' . $group->id;
                    @endphp

                    <label class="mc-target-option">

                        <input
                            type="checkbox"
                            name="targets[]"
                            class="group-target"
                            value="{{ $target }}"
                            data-group-id="{{ $group->id }}"
                            data-group-name="{{ $group->name }}"
                            @checked(
                                in_array(
                                    $target,
                                    $selectedTargets
                                )
                            )
                        >

                        <span>
                            {{ $group->name }}
                        </span>

                    </label>

                @empty

                    <p class="mc-help">
                        No tienes grupos asignados.
                    </p>

                @endforelse

            </div>


            {{-- ESTUDIANTES INDIVIDUALES --}}

            <h3 class="mc-target-title">
                Estudiantes individuales
            </h3>

            <p class="mc-help">
                Los estudiantes se filtrarán automáticamente
                según los grupos seleccionados.
                Si marcas un grupo completo, todos sus
                estudiantes estarán incluidos.
            </p>


            {{-- INFORMACIÓN DEL FILTRO --}}

            <div
                class="mc-filter-info"
                id="studentFilterInfo"
            >
                Mostrando todos tus estudiantes asignados.
            </div>


            {{-- LISTADO DE ESTUDIANTES --}}

            <div
                class="mc-targets"
                id="studentTargetsContainer"
            >

                @foreach($students as $student)

                    @php

                        $target = 'STUDENT:' . $student->id;

                        $studentGroup = collect($groups)
                            ->firstWhere(
                                'id',
                                $student->group_id
                            );

                        $studentGroupName =
                            $studentGroup->name
                            ?? trim(
                                ($student->grade_name ?? '')
                                . ' ' .
                                ($student->group_name ?? '')
                            );

                    @endphp

                    <label
                        class="mc-target-option student-option"
                        data-group-id="{{ $student->group_id }}"
                    >

                        <input
                            type="checkbox"
                            name="targets[]"
                            class="student-target"
                            value="{{ $target }}"
                            data-group-id="{{ $student->group_id }}"
                            @checked(
                                in_array(
                                    $target,
                                    $selectedTargets
                                )
                            )
                        >

                        <span class="mc-student-info">

                            <span>
                                {{ $student->name }}
                                {{ $student->last_name }}
                            </span>

                            <span class="mc-student-group">
                                {{ $studentGroupName }}
                            </span>

                        </span>

                    </label>

                @endforeach

            </div>


            {{-- SIN ESTUDIANTES --}}

            <div
                class="mc-no-students"
                id="noStudentsMessage"
                hidden
            >
                No hay estudiantes disponibles
                para los grupos seleccionados.
            </div>


            {{-- CONTADOR --}}

            <div
                class="mc-selection-count"
                id="selectionCount"
            >
                Ningún destinatario seleccionado.
            </div>


            @error('targets')
                <p class="mc-error">
                    {{ $message }}
                </p>
            @enderror

            @error('targets.*')
                <p class="mc-error">
                    {{ $message }}
                </p>
            @enderror

        </div>


        {{-- OPCIONES DE PUBLICACIÓN --}}

        <div class="mc-form-section">

            <h2 class="mc-section-title">
                Opciones de publicación
            </h2>

            <p class="mc-help">
                Elige cómo deseas compartir
                esta información con las familias.
            </p>

            <div class="mc-publish-options">


                {{-- PUBLICAR PARA TODOS --}}

                <div class="mc-publish-card all-groups">

                    <svg
                        width="30"
                        height="30"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="#263B59"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>

                    <h3>
                        Todos mis grupos
                    </h3>

                    <p>
                        Comparte esta publicación con
                        los padres o tutores de todos
                        los grupos que tienes asignados.
                        No necesitas seleccionar destinatarios.
                    </p>

                    <button
                        type="submit"
                        name="action"
                        value="publish"
                        id="publishAllButton"
                        class="mc-publish-button mc-publish-all"
                        @disabled(count($groups) === 0)
                    >
                        Publicar para todos mis grupos
                    </button>

                </div>


                {{-- PUBLICAR SELECCIONADOS --}}

                <div class="mc-publish-card selected-group">

                    <svg
                        width="30"
                        height="30"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="#263B59"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M2 21v-2a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v2"/>
                        <path d="m17 11 2 2 4-4"/>
                    </svg>

                    <h3>
                        Destinatarios seleccionados
                    </h3>

                    <p>
                        Comparte esta publicación únicamente
                        con los grupos o estudiantes
                        que seleccionaste anteriormente.
                    </p>

                    <button
                        type="submit"
                        name="action"
                        value="publish"
                        id="publishSelectedButton"
                        class="mc-publish-button mc-publish-selected"
                    >
                        Publicar para el grupo seleccionado
                    </button>

                </div>

            </div>

        </div>


        {{-- GUARDAR BORRADOR Y CANCELAR --}}

        <div class="mc-form-actions">

            <button
                type="submit"
                name="action"
                value="draft"
                id="draftButton"
                class="mc-btn mc-secondary"
            >
                Guardar borrador
            </button>

            <a
                href="{{ route('teacher.communications.index', [
                    'module' => $module
                ]) }}"
                class="mc-btn mc-secondary"
            >
                Cancelar
            </a>

        </div>

    </form>

</div>


{{-- FUNCIONALIDAD JAVASCRIPT --}}

<script>

document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById(
        'communicationForm'
    );

    const publishAllButton = document.getElementById(
        'publishAllButton'
    );

    const publishSelectedButton = document.getElementById(
        'publishSelectedButton'
    );

    const selectionCount = document.getElementById(
        'selectionCount'
    );

    const studentFilterInfo = document.getElementById(
        'studentFilterInfo'
    );

    const noStudentsMessage = document.getElementById(
        'noStudentsMessage'
    );

    const groupTargets = Array.from(
        document.querySelectorAll('.group-target')
    );

    const studentTargets = Array.from(
        document.querySelectorAll('.student-target')
    );

    const studentOptions = Array.from(
        document.querySelectorAll('.student-option')
    );

    const allTargets = [
        ...groupTargets,
        ...studentTargets
    ];


    // ========================================
    // FILTRAR ESTUDIANTES SEGÚN EL GRUPO
    // ========================================

    function filterStudents() {

        const selectedGroups = groupTargets.filter(
            target => target.checked
        );

        const selectedGroupIds = selectedGroups.map(
            target => target.dataset.groupId
        );

        const selectedGroupNames = selectedGroups.map(
            target => target.dataset.groupName
        );

        let visibleStudents = 0;


        studentOptions.forEach(function (option) {

            const studentGroupId =
                option.dataset.groupId;

            const checkbox = option.querySelector(
                '.student-target'
            );

            const showStudent =
                selectedGroupIds.length === 0 ||
                selectedGroupIds.includes(studentGroupId);


            // Mostrar u ocultar estudiante

            option.hidden = !showStudent;

            checkbox.disabled = !showStudent;


            // Desmarcar estudiantes ocultos

            if (!showStudent) {

                checkbox.checked = false;

            } else {

                visibleStudents++;

            }

        });


        // Mostrar información del filtro

        if (selectedGroups.length === 0) {

            studentFilterInfo.textContent =
                'Mostrando todos tus estudiantes asignados. ' +
                'Total: ' + visibleStudents;

        } else {

            studentFilterInfo.textContent =
                'Mostrando estudiantes de: ' +
                selectedGroupNames.join(', ') +
                '. Total: ' + visibleStudents;

        }


        // Mostrar mensaje si no hay estudiantes

        noStudentsMessage.hidden =
            visibleStudents > 0;


        updateSelection();

    }


    // ========================================
    // ACTUALIZAR CONTADOR
    // ========================================

    function updateSelection() {

        const selectedGroups = groupTargets.filter(
            target => target.checked
        ).length;

        const selectedStudents = studentTargets.filter(
            target => target.checked &&
                      !target.disabled
        ).length;

        const total = selectedGroups + selectedStudents;


        if (total === 0) {

            selectionCount.textContent =
                'Ningún destinatario seleccionado. ' +
                'Puedes publicar para todos tus grupos.';

        } else {

            selectionCount.textContent =
                'Selección actual: ' +
                selectedGroups + ' grupo(s) y ' +
                selectedStudents +
                ' estudiante(s) individual(es).';

        }

        publishSelectedButton.disabled =
            total === 0;

    }


    // ========================================
    // DETECTAR CAMBIOS DE GRUPO
    // ========================================

    groupTargets.forEach(function (target) {

        target.addEventListener(
            'change',
            filterStudents
        );

    });


    // ========================================
    // DETECTAR SELECCIÓN DE ESTUDIANTES
    // ========================================

    studentTargets.forEach(function (target) {

        target.addEventListener(
            'change',
            updateSelection
        );

    });


    // ========================================
    // CONTROLAR PUBLICACIÓN
    // ========================================

    form.addEventListener('submit', function (event) {

        const submitter = event.submitter;


        // PUBLICAR PARA TODOS MIS GRUPOS

        if (submitter === publishAllButton) {

            if (groupTargets.length === 0) {

                event.preventDefault();

                alert(
                    'No tienes grupos asignados.'
                );

                return;

            }

            const groupNames = groupTargets.map(
                target => target.dataset.groupName
            );

            const confirmed = confirm(
                '¿Deseas publicar esta información ' +
                'para todos tus grupos asignados?\n\n' +
                groupNames.join('\n')
            );

            if (!confirmed) {

                event.preventDefault();

                return;

            }


            // Seleccionar todos los grupos

            groupTargets.forEach(function (target) {

                target.checked = true;

            });


            // Evitar destinatarios redundantes

            studentTargets.forEach(function (target) {

                target.checked = false;

            });

            filterStudents();

            return;

        }


        // PUBLICAR SELECCIONADOS O GUARDAR BORRADOR

        const selected = allTargets.filter(
            target => target.checked &&
                      !target.disabled
        );

        if (selected.length === 0) {

            event.preventDefault();

            alert(
                'Debes seleccionar al menos un grupo ' +
                'o estudiante como destinatario.'
            );

            return;

        }


        // CONFIRMAR PUBLICACIÓN SELECCIONADA

        if (submitter === publishSelectedButton) {

            const selectedGroups = groupTargets.filter(
                target => target.checked
            );

            const selectedStudents = studentTargets.filter(
                target => target.checked &&
                          !target.disabled
            );

            const groupNames = selectedGroups.map(
                target => target.dataset.groupName
            );

            let message =
                '¿Deseas publicar únicamente para ' +
                'los destinatarios seleccionados?\n\n';

            if (groupNames.length > 0) {

                message +=
                    'Grupos completos:\n' +
                    groupNames.join('\n') +
                    '\n\n';

            }

            message +=
                'Estudiantes individuales seleccionados: ' +
                selectedStudents.length;

            const confirmed = confirm(message);

            if (!confirmed) {

                event.preventDefault();

                return;

            }

        }


        // Evitar guardar estudiantes redundantes
        // cuando ya se seleccionó su grupo completo.

        const selectedGroupIds = groupTargets
            .filter(target => target.checked)
            .map(target => target.dataset.groupId);

        studentTargets.forEach(function (target) {

            if (
                target.checked &&
                selectedGroupIds.includes(
                    target.dataset.groupId
                )
            ) {

                target.checked = false;

            }

        });

    });


    // ========================================
    // VALIDAR FECHAS DEL CALENDARIO
    // ========================================

    const startsAt = document.getElementById(
        'starts_at'
    );

    const endsAt = document.getElementById(
        'ends_at'
    );

    if (startsAt && endsAt) {

        function updateEndDate() {

            endsAt.min = startsAt.value;

            if (
                endsAt.value &&
                startsAt.value &&
                endsAt.value < startsAt.value
            ) {

                endsAt.value = '';

            }

        }

        startsAt.addEventListener(
            'change',
            updateEndDate
        );

        updateEndDate();

    }


    // ========================================
    // CARGAR ESTADO INICIAL
    // ========================================

    filterStudents();

});

</script>

@endsection