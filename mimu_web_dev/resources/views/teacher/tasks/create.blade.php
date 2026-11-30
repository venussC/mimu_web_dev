@extends('layouts.teacher')

@section('title', 'Nueva tarea · MIMU')

@section('page')

<div class="ttl">

    <h1>Nueva tarea</h1>

    <p>
        Crea una actividad para tus estudiantes.
    </p>

</div>

@include('partials.flash')

@if ($assignments->isEmpty())

    <div class="academic-panel">

        <p class="mut">
            No tienes asignaciones académicas activas.
        </p>

    </div>

@else

    <form method="POST"
          action="{{ route('teacher.tasks.store') }}">

        @csrf

        <div class="academic-panel">

            <h3>Información de la tarea</h3>

            <div class="academic-field">

                <label for="teaching_assignment_id">
                    Grupo y materia
                </label>

                <select name="teaching_assignment_id"
                        id="teaching_assignment_id"
                        required>

                    <option value="">
                        Selecciona una asignación
                    </option>

                    @foreach ($assignments as $assignment)

                        <option value="{{ $assignment->id }}"
                                data-group="{{ $assignment->group_id }}"
                                @selected(old('teaching_assignment_id') === $assignment->id)>

                            {{ $assignment->label }}

                        </option>

                    @endforeach

                </select>

            </div>

            <div class="academic-field">

                <label for="title">
                    Título de la tarea
                </label>

                <input name="title"
                       id="title"
                       value="{{ old('title') }}"
                       maxlength="200"
                       placeholder="Ej. Reconocimiento de figuras geométricas"
                       required>

            </div>

            <div class="academic-field">

                <label for="description">
                    Descripción e instrucciones
                </label>

                <textarea name="description"
                          id="description"
                          maxlength="5000"
                          placeholder="Escribe las instrucciones de la actividad..."
                          required>{{ old('description') }}</textarea>

            </div>

            <div class="academic-field">

                <label for="due_at">
                    Fecha y hora de entrega
                </label>

                <input type="datetime-local"
                       name="due_at"
                       id="due_at"
                       value="{{ old('due_at') }}"
                       required>

                <small>
                    Se utiliza la zona horaria de la institución.
                </small>

            </div>

        </div>

        <div class="academic-panel">

            <h3>Destinatarios</h3>

            <label class="academic-recipient">

                <input type="radio"
                       name="recipient_mode"
                       value="GROUP"
                       @checked(old('recipient_mode', 'GROUP') === 'GROUP')>

                Todos los estudiantes del grupo

            </label>

            <label class="academic-recipient">

                <input type="radio"
                       name="recipient_mode"
                       value="STUDENTS"
                       @checked(old('recipient_mode') === 'STUDENTS')>

                Seleccionar estudiantes específicos

            </label>

            <div id="studentSelection" hidden>

                @foreach ($students as $student)

                    <label class="academic-recipient student-option"
                           data-group="{{ $student->group_id }}"
                           hidden>

                        <input type="checkbox"
                               name="student_ids[]"
                               value="{{ $student->id }}"
                               @checked(in_array($student->id, old('student_ids', [])))>

                        {{ $student->name }}
                        {{ $student->last_name }}

                    </label>

                @endforeach

                <p id="emptyStudents"
                   class="mut"
                   hidden>

                    No hay estudiantes disponibles.

                </p>

            </div>

            <p class="mut" id="studentCount"></p>

        </div>

        <div class="academic-help">

            Si guardas como borrador, los tutores todavía
            no podrán visualizar la tarea.

            Al publicarla, quedará disponible para los
            estudiantes seleccionados y sus tutores vinculados.

        </div>

        <div class="academic-actions">

            <button class="btn alt"
                    type="submit"
                    name="action"
                    value="DRAFT">

                Guardar borrador

            </button>

            <button class="btn"
                    type="submit"
                    name="action"
                    value="PUBLISH"
                    onclick="return confirm('¿Deseas publicar esta tarea?')">

                Publicar tarea

            </button>

            <a class="academic-action"
               href="{{ route('teacher.tasks.index') }}">

                Cancelar

            </a>

        </div>

    </form>

    <script>

        const assignmentSelect =
            document.getElementById('teaching_assignment_id');

        const selection =
            document.getElementById('studentSelection');

        const studentOptions =
            document.querySelectorAll('.student-option');

        function updateRecipients() {

            const selectedGroup =
                assignmentSelect.selectedOptions[0]
                    ?.dataset.group;

            const mode = document.querySelector(
                'input[name="recipient_mode"]:checked'
            )?.value;

            selection.hidden = mode !== 'STUDENTS';

            let available = 0;

            studentOptions.forEach(function (option) {

                const matches =
                    option.dataset.group === selectedGroup;

                option.hidden = !matches;

                const input = option.querySelector('input');

                input.disabled =
                    !matches || mode !== 'STUDENTS';

                if (!matches) {
                    input.checked = false;
                }

                if (matches) available++;

            });

            document.getElementById('emptyStudents')
                .hidden = available !== 0;

            document.getElementById('studentCount')
                .textContent = selectedGroup
                    ? available + ' estudiantes disponibles en el grupo.'
                    : 'Selecciona un grupo y una materia.';

        }

        assignmentSelect.addEventListener(
            'change',
            updateRecipients
        );

        document.querySelectorAll(
            'input[name="recipient_mode"]'
        ).forEach(function (radio) {

            radio.addEventListener(
                'change',
                updateRecipients
            );

        });

        updateRecipients();

    </script>

@endif

@endsection