@extends('layouts.admin')

@section('title', 'Docentes · MIMU')

@section('page')

<style>

    /* ASIGNACIONES ACADÉMICAS */

    .assignment-row {
        background: #fdf9f5;
        border: 1px solid #eae7e2;
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 12px;
    }

    .assignment-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
        color: #15243f;
    }

    .assignment-remove {
        border: none;
        background: #ffe4d5;
        color: #a65330;
        border-radius: 8px;
        padding: 7px 12px;
        font: inherit;
        font-size: .78rem;
        cursor: pointer;
        transition: background .2s ease;
    }

    .assignment-remove:hover {
        background: #ffd0b8;
    }

    .assignment-remove[hidden] {
        display: none;
    }

    .assignment-add {
        width: 100%;
        border: 1px dashed #e9a787;
        border-radius: 10px;
        background: #fff0e7;
        color: #a65330;
        padding: 12px;
        margin-bottom: 16px;
        font: inherit;
        font-weight: 600;
        cursor: pointer;
        transition: background .2s ease;
    }

    .assignment-add:hover {
        background: #ffdfcc;
    }

    .assignment-add:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    /* TARJETAS DE GRUPOS Y MATERIAS */

    .teacher-assignment {
        background: #fff0e7;
        border: 1px solid #f8e3d5;
        border-radius: 10px;
        padding: 10px;
        margin: 6px 0;
        font-size: .78rem;
        text-align: left;
        line-height: 1.5;
    }

    .teacher-assignment strong {
        display: block;
        color: #15243f;
        margin-bottom: 3px;
        font-weight: 600;
    }

    .teacher-assignment span {
        color: #645a55;
    }

    /* ESTADOS DE LAS CUENTAS */

    .teacher-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 9px 12px;
        border-radius: 12px;
        font-size: .73rem;
        line-height: 1.4;
        text-align: center;
        font-weight: 600;
        max-width: 145px;
        white-space: normal;
        box-sizing: border-box;
    }

    .teacher-status svg {
        width: 15px;
        height: 15px;
        flex-shrink: 0;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    /* Primer ingreso pendiente */

    .teacher-status.pending {
        background: #ffe4d5;
        color: #a65330;
        border: 1px solid #f5cbb5;
    }

    /* Términos pendientes */

    .teacher-status.terms {
        background: #fff3cd;
        color: #856404;
        border: 1px solid #f2e1a6;
    }

    /* Cuenta activada */

    .teacher-status.active {
        background: #e3f3e8;
        color: #32734c;
        border: 1px solid #cce7d5;
    }

    /* TABLA DE DOCENTES */

    .teacher-table td {
        vertical-align: middle;
    }

    .teacher-email {
        font-size: .82rem;
        overflow-wrap: anywhere;
    }

    .teacher-name {
        color: #15243f;
        font-weight: 500;
    }

    .teacher-form-note {
        background: #fdf9f5;
        border-left: 3px solid #ff9a70;
        border-radius: 6px;
        padding: 12px;
        margin: 12px 0 16px;
        font-size: .75rem;
        line-height: 1.6;
        color: #777;
    }

</style>

<div class="ttl">

    <h1>Docentes</h1>

    <p>{{ $teachers->count() }} docentes registrados</p>

</div>

<div class="two">

    {{-- LISTADO DE DOCENTES --}}

    <div class="box">

        <h3>Docentes registrados</h3>

        @if ($teachers->isEmpty())

            <p class="mut">
                No hay docentes registrados.
            </p>

        @else

            <div class="tw">

                <table class="teacher-table">

                    <tr>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Asignaciones</th>
                        <th>Estado</th>
                    </tr>

                    @foreach ($teachers as $teacher)

                        <tr>

                            {{-- Nombre del docente --}}

                            <td class="l teacher-name">

                                {{ $teacher->name }}
                                {{ $teacher->last_name }}

                            </td>

                            {{-- Correo electrónico --}}

                            <td class="teacher-email">

                                {{ $teacher->email }}

                            </td>

                            {{-- Grupos y materias asignadas --}}

                            <td>

                                @forelse ($teacher->assignments as $assignment)

                                    <div class="teacher-assignment">

                                        <strong>
                                            {{ $assignment->group_name }}
                                        </strong>

                                        <span>
                                            {{ $assignment->subject_name }}
                                        </span>

                                    </div>

                                @empty

                                    <span class="mut">
                                        Sin asignar
                                    </span>

                                @endforelse

                            </td>

                            {{-- Estado de la cuenta --}}

                            <td>

                                @if ($teacher->must_change_password)

                                    <span class="teacher-status pending">

                                        <svg viewBox="0 0 24 24"
                                             aria-hidden="true">

                                            <circle cx="12"
                                                    cy="12"
                                                    r="9"/>

                                            <path d="M12 7v5l3 2"/>

                                        </svg>

                                        <span>
                                            Primer ingreso pendiente
                                        </span>

                                    </span>

                                @elseif (!$teacher->terms_accepted)

                                    <span class="teacher-status terms">

                                        <svg viewBox="0 0 24 24"
                                             aria-hidden="true">

                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>

                                            <path d="M14 2v6h6"/>

                                            <path d="M8 13h8M8 17h6"/>

                                        </svg>

                                        <span>
                                            Términos pendientes
                                        </span>

                                    </span>

                                @else

                                    <span class="teacher-status active">

                                        <svg viewBox="0 0 24 24"
                                             aria-hidden="true">

                                            <circle cx="12"
                                                    cy="12"
                                                    r="9"/>

                                            <path d="m8 12 3 3 5-6"/>

                                        </svg>

                                        <span>Activada</span>

                                    </span>

                                @endif

                            </td>

                        </tr>

                    @endforeach

                </table>

            </div>

        @endif

    </div>

    {{-- FORMULARIO PARA CREAR DOCENTE --}}

    <form class="box"
          method="POST"
          action="{{ route('admin.teachers.store') }}">

        @csrf

        <h3>Agregar docente</h3>

        <label for="name">Nombre</label>

        <input id="name"
               name="name"
               value="{{ old('name') }}"
               placeholder="Nombre"
               maxlength="120"
               required>

        <label for="last_name">Apellido</label>

        <input id="last_name"
               name="last_name"
               value="{{ old('last_name') }}"
               placeholder="Apellido"
               maxlength="120"
               required>

        <label for="email">Correo electrónico</label>

        <input id="email"
               name="email"
               type="email"
               value="{{ old('email') }}"
               placeholder="correo@ejemplo.com"
               maxlength="255"
               required>

        <label for="phone">Teléfono (opcional)</label>

        <input id="phone"
               name="phone"
               type="tel"
               value="{{ old('phone') }}"
               placeholder="+507 6000-0000"
               maxlength="30">

        {{-- ASIGNACIONES ACADÉMICAS --}}

        <h3 style="margin:20px 0 12px">
            Asignaciones académicas
        </h3>

        <div id="assignmentsContainer">

            @foreach (old('assignments', [
                ['group_id' => '', 'subject_id' => '']
            ]) as $index => $assignment)

                <div class="assignment-row">

                    <div class="assignment-header">

                        <strong>Asignación</strong>

                        <button type="button"
                                class="assignment-remove">

                            Quitar

                        </button>

                    </div>

                    <label>Grupo</label>

                    <select name="assignments[{{ $index }}][group_id]"
                            required>

                        <option value="">
                            Selecciona un grupo
                        </option>

                        @foreach ($groups as $group)

                            <option value="{{ $group->id }}"
                                @selected(($assignment['group_id'] ?? '') == $group->id)>

                                {{ $group->name }}

                            </option>

                        @endforeach

                    </select>

                    <label>Materia</label>

                    <select name="assignments[{{ $index }}][subject_id]"
                            required>

                        <option value="">
                            Selecciona una materia
                        </option>

                        @foreach ($subjects as $subject)

                            <option value="{{ $subject->id }}"
                                @selected(($assignment['subject_id'] ?? '') == $subject->id)>

                                {{ $subject->name }}

                            </option>

                        @endforeach

                    </select>

                </div>

            @endforeach

        </div>

        <button type="button"
                id="addAssignment"
                class="assignment-add">

            + Agregar otra asignación

        </button>

        {{-- INFORMACIÓN SOBRE LA CONTRASEÑA TEMPORAL --}}

        <div class="teacher-form-note">

            Se generará automáticamente una contraseña
            temporal para acceder a MIMU Web.

            El docente deberá cambiarla durante su
            primer inicio de sesión y aceptar los
            términos y condiciones.

        </div>

        <button class="btn"
                type="submit">

            Crear cuenta

        </button>

        @include('partials.flash')

    </form>

</div>

{{-- PLANTILLA PARA AGREGAR NUEVAS ASIGNACIONES --}}

<template id="assignmentTemplate">

    <div class="assignment-row">

        <div class="assignment-header">

            <strong>Asignación</strong>

            <button type="button"
                    class="assignment-remove">

                Quitar

            </button>

        </div>

        <label>Grupo</label>

        <select data-field="group_id" required>

            <option value="">
                Selecciona un grupo
            </option>

            @foreach ($groups as $group)

                <option value="{{ $group->id }}">

                    {{ $group->name }}

                </option>

            @endforeach

        </select>

        <label>Materia</label>

        <select data-field="subject_id" required>

            <option value="">
                Selecciona una materia
            </option>

            @foreach ($subjects as $subject)

                <option value="{{ $subject->id }}">

                    {{ $subject->name }}

                </option>

            @endforeach

        </select>

    </div>

</template>

<script>

    const container = document.getElementById(
        'assignmentsContainer'
    );

    const template = document.getElementById(
        'assignmentTemplate'
    );

    const addButton = document.getElementById(
        'addAssignment'
    );

    // Actualizar la numeración de las asignaciones.

    function updateAssignments() {

        const rows = container.querySelectorAll(
            '.assignment-row'
        );

        rows.forEach((row, index) => {

            row.querySelector('strong').textContent =
                'Asignación ' + (index + 1);

            const selects = row.querySelectorAll('select');

            selects[0].name =
                `assignments[${index}][group_id]`;

            selects[1].name =
                `assignments[${index}][subject_id]`;

            const removeButton = row.querySelector(
                '.assignment-remove'
            );

            removeButton.hidden = rows.length === 1;

        });

        addButton.disabled = rows.length >= 30;

    }

    // Agregar una nueva asignación académica.

    addButton.addEventListener('click', function () {

        if (container.children.length >= 30) {
            return;
        }

        const newRow = template.content.cloneNode(true);

        container.appendChild(newRow);

        updateAssignments();

    });

    // Eliminar una asignación del formulario.

    container.addEventListener('click', function (event) {

        const button = event.target.closest(
            '.assignment-remove'
        );

        if (!button) {
            return;
        }

        if (container.children.length > 1) {

            button.closest('.assignment-row').remove();

            updateAssignments();

        }

    });

    updateAssignments();

</script>

@endsection