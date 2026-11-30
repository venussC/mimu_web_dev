
@extends('layouts.admin')

@section('title', 'Comunicaciones | MIMU')

@section('page')

@include('admin.communications.styles')

@php

    $editing = !is_null($item);

    $selectedTargets = old('targets', $selected);

    $institutionSelected = in_array(
        'INSTITUTION',
        $selectedTargets
    );

@endphp

<div class="ac-header">

    <div>

        <h1>

            {{ $editing ? 'Editar' : 'Crear' }}

            {{ $config['singular'] }}

        </h1>

        <p>

            Completa la información y selecciona los destinatarios.

        </p>

    </div>

    <a class="ac-btn ac-secondary"
       href="{{ route('admin.communications.index', [
            'module' => $module
       ]) }}">

        ← Volver

    </a>

</div>

@include('partials.flash')

<form method="POST"

      class="ac-form"

      action="{{ $editing

        ? route('admin.communications.update', [
            'module' => $module,
            'id' => $item->id
        ])

        : route('admin.communications.store', [
            'module' => $module
        ])

      }}">

    @csrf

    @if($editing)

        @method('PUT')

    @endif

    {{-- INFORMACIÓN PRINCIPAL --}}

    <div class="ac-panel">

        <h3>Información general</h3>

        <div class="ac-field">

            <label for="title">Título</label>

            <input type="text"
                   id="title"
                   name="title"
                   maxlength="200"
                   value="{{ old('title', $item->title ?? '') }}"
                   placeholder="Escribe el título"
                   required>

        </div>

        <div class="ac-field">

            <label for="body">

                {{ $module === 'mensajes'
                    ? 'Mensaje'
                    : 'Descripción' }}

            </label>

            <textarea id="body"
                      name="body"
                      maxlength="10000"
                      placeholder="Escribe el contenido de la publicación"
                      required>{{ old('body', $item->{$config['body']} ?? '') }}</textarea>

        </div>

        {{-- CAMPOS EXCLUSIVOS DEL CALENDARIO --}}

        @if($module === 'calendario')

            <div class="ac-field">

                <label for="event_type">Tipo de evento</label>

                <select id="event_type"
                        name="event_type"
                        required>

                    @foreach([
                        'ACTIVITY' => 'Actividad',
                        'MEETING' => 'Reunión',
                        'REMINDER' => 'Recordatorio',
                        'SUBMISSION' => 'Entrega'
                    ] as $key => $label)

                        <option value="{{ $key }}"

                            @selected(
                                old(
                                    'event_type',
                                    $item->event_type ?? 'ACTIVITY'
                                ) === $key
                            )>

                            {{ $label }}

                        </option>

                    @endforeach

                </select>

            </div>

            <div class="ac-two">

                <div class="ac-field">

                    <label for="starts_at">
                        Fecha y hora de inicio
                    </label>

                    <input type="datetime-local"
                           id="starts_at"
                           name="starts_at"
                           value="{{ old(
                                'starts_at',

                                !empty($item->starts_at)

                                ? \Illuminate\Support\Carbon::parse(
                                    $item->starts_at
                                  )
                                    ->setTimezone($timezone)
                                    ->format('Y-m-d\TH:i')

                                : ''
                           ) }}"
                           required>

                </div>

                <div class="ac-field">

                    <label for="ends_at">
                        Fecha y hora de finalización
                    </label>

                    <input type="datetime-local"
                           id="ends_at"
                           name="ends_at"
                           value="{{ old(
                                'ends_at',

                                !empty($item->ends_at)

                                ? \Illuminate\Support\Carbon::parse(
                                    $item->ends_at
                                  )
                                    ->setTimezone($timezone)
                                    ->format('Y-m-d\TH:i')

                                : ''
                           ) }}">

                </div>

            </div>

            <div class="ac-field">

                <label for="location">Lugar</label>

                <input type="text"
                       id="location"
                       name="location"
                       maxlength="250"
                       value="{{ old(
                            'location',
                            $item->location ?? ''
                       ) }}"
                       placeholder="Ejemplo: Salón de actividades">

            </div>

        @endif

    </div>

    {{-- DESTINATARIOS --}}

    <div class="ac-panel">

        <h3>Destinatarios</h3>

        <p class="ac-help">

            Selecciona si deseas publicar para toda la institución,
            determinados grupos o estudiantes específicos.

        </p>

        <label class="ac-target">

            <input type="checkbox"
                   id="institutionTarget"
                   name="targets[]"
                   value="INSTITUTION"
                   @checked($institutionSelected)>

            <div>

                <strong>Toda la institución</strong>

                <div class="ac-help">

                    Padres y tutores autorizados de la institución.

                </div>

            </div>

        </label>

        <div id="specificTargets">

            <div class="ac-audience-title">

                Seleccionar grupos

            </div>

            <div class="ac-targets">

                @forelse($groups as $group)

                    <label class="ac-target">

                        <input type="checkbox"
                               class="specific-target"
                               name="targets[]"
                               value="GROUP:{{ $group->id }}"

                               @checked(
                                    in_array(
                                        'GROUP:' . $group->id,
                                        $selectedTargets
                                    )
                               )>

                        {{ $group->grade_name }}

                        {{ $group->name }}

                    </label>

                @empty

                    <p class="ac-help">

                        No hay grupos activos disponibles.

                    </p>

                @endforelse

            </div>

            <div class="ac-audience-title">

                Seleccionar estudiantes

            </div>

            <div class="ac-field">

                <label for="studentGroup">

                    Filtrar estudiantes por grupo

                </label>

                <select id="studentGroup">

                    <option value="">
                        Todos los grupos
                    </option>

                    @foreach($groups as $group)

                        <option value="{{ $group->id }}">

                            {{ $group->grade_name }}

                            {{ $group->name }}

                        </option>

                    @endforeach

                </select>

            </div>

            <div class="ac-targets">

                @forelse($students->unique('id') as $student)

                    <label class="ac-target student-target"

                           data-groups="{{ $students
                                ->where('id', $student->id)
                                ->pluck('group_id')
                                ->implode(',')
                           }}">

                        <input type="checkbox"
                               class="specific-target"
                               name="targets[]"
                               value="STUDENT:{{ $student->id }}"

                               @checked(
                                    in_array(
                                        'STUDENT:' . $student->id,
                                        $selectedTargets
                                    )
                               )>

                        {{ $student->name }}

                        {{ $student->last_name }}

                    </label>

                @empty

                    <p class="ac-help">

                        No hay estudiantes activos disponibles.

                    </p>

                @endforelse

            </div>

            <p class="ac-help">

                Los estudiantes seleccionados se conservan aunque
                cambies el filtro de grupo.

            </p>

        </div>

    </div>

    {{-- ACCIONES --}}

    <div class="ac-panel">

        <h3>Publicación</h3>

        <p class="ac-help">

            Puedes guardar la información como borrador o publicarla
            para los destinatarios seleccionados.

        </p>

        <div class="ac-actions">

            <button type="submit"
                    name="action"
                    value="draft"
                    class="ac-btn ac-secondary">

                Guardar borrador

            </button>

            <button type="submit"
                    name="action"
                    value="publish"
                    class="ac-btn">

                Publicar {{ $config['singular'] }}

            </button>

            <a class="ac-btn ac-secondary"
               href="{{ route('admin.communications.index', [
                    'module' => $module
               ]) }}">

                Cancelar

            </a>

        </div>

    </div>

</form>

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const institution = document.getElementById(
            'institutionTarget'
        );

        const specificTargets = document.getElementById(
            'specificTargets'
        );

        const specificInputs = document.querySelectorAll(
            '.specific-target'
        );

        const studentGroup = document.getElementById(
            'studentGroup'
        );

        const students = document.querySelectorAll(
            '.student-target'
        );

        function updateAudience() {

            const all = institution.checked;

            specificTargets.classList.toggle(
                'ac-hidden',
                all
            );

            specificInputs.forEach(function (input) {

                input.disabled = all;

            });
        }

        function filterStudents() {

            const selectedGroup = studentGroup.value;

            students.forEach(function (student) {

                const groups = student.dataset.groups.split(',');

                const visible = !selectedGroup ||
                    groups.includes(selectedGroup);

                student.classList.toggle(
                    'ac-hidden',
                    !visible
                );
            });
        }

        institution.addEventListener(
            'change',
            updateAudience
        );

        studentGroup.addEventListener(
            'change',
            filterStudents
        );

        updateAudience();

        filterStudents();

    });

</script>

@endsection
