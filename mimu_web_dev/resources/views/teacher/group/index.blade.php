@extends('layouts.teacher')

@section('title', 'Mi grupo · MIMU')

@section('page')

<style>

    .group-filters {
        display: flex;
        align-items: flex-end;
        gap: 18px;
        flex-wrap: wrap;
        margin-bottom: 24px;
    }

    .group-field {
        display: flex;
        flex-direction: column;
        gap: 8px;
        flex: 1;
        min-width: 200px;
        max-width: 340px;
    }

    .group-field label {
        color: #15243f;
        font-weight: 700;
        font-size: .9rem;
    }

    .group-field select,
    .group-field input {
        width: 100%;
        background: #fff;
        border: 1px solid #eae7e2;
        border-radius: 12px;
        padding: 12px 14px;
        color: #15243f;
        font: inherit;
    }

    .group-summary {
        display: flex;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 24px;
    }

    .group-summary-card {
        background: #fff;
        border: 1px solid #eae7e2;
        border-radius: 16px;
        padding: 18px 24px;
        flex: 1;
        min-width: 150px;
    }

    .group-summary-card strong {
        display: block;
        font-size: 1.8rem;
        color: #15243f;
        margin-bottom: 6px;
    }

    .group-summary-card span {
        color: #777;
        font-size: .85rem;
    }

    .group-student {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .group-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #ffeadc;
        color: #b85d38;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        flex-shrink: 0;
    }

    .group-action {
        display: inline-block;
        background: #fff0e7;
        color: #a65330 !important;
        padding: 9px 14px;
        border-radius: 10px;
        font-weight: 700;
        font-size: .82rem;
        text-decoration: none !important;
    }

    .group-action:hover {
        background: #ffdbca;
    }

</style>

<div class="ttl">

    <h1>Mi grupo</h1>

    <p>Consulta los estudiantes que tienes asignados.</p>

</div>

<div class="group-summary">

    <div class="group-summary-card">
        <strong>{{ $groups->count() }}</strong>
        <span>Grupos asignados</span>
    </div>

    <div class="group-summary-card">
        <strong>{{ $students->count() }}</strong>
        <span>Estudiantes en la selección</span>
    </div>

    <div class="group-summary-card">
        <strong>{{ $pendingKeys->count() }}</strong>
        <span>Seguimientos pendientes</span>
    </div>

</div>

<div class="box">

    <div class="group-filters">

        <form method="GET"
              action="{{ route('teacher.group.index') }}"
              class="group-field">

            <label for="group_id">
                Seleccionar grupo
            </label>

            <select name="group_id"
                    id="group_id"
                    onchange="this.form.submit()">

                <option value="">
                    Todos mis grupos
                </option>

                @foreach ($groups as $group)

                    <option value="{{ $group->id }}"
                        @selected($selectedGroup === $group->id)>

                        {{ $group->name }}

                    </option>

                @endforeach

            </select>

        </form>

        <div class="group-field">

            <label for="q">
                Buscar estudiante
            </label>

            <input id="q"
                   placeholder="Nombre del estudiante">

        </div>

    </div>

    @if ($students->isEmpty())

        <p class="mut" style="padding:16px">
            No hay estudiantes en la selección actual.
        </p>

    @else

        <div class="tw">

            <table>

                <thead>

                    <tr>
                        <th>Estudiante</th>
                        <th>Grupo</th>
                        <th>Seguimiento de hoy</th>
                        <th>Acción</th>
                    </tr>

                </thead>

                <tbody>

                    @foreach ($students as $student)

                        @php
                            $pending = $pendingKeys->contains(
                                $student->id . ':' . $student->group_id
                            );
                        @endphp

                        <tr data-name="{{ mb_strtolower($student->name.' '.$student->last_name) }}">

                            <td class="l">

                                <div class="group-student">

                                    <div class="group-avatar">

                                        {{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}{{ mb_strtoupper(mb_substr($student->last_name, 0, 1)) }}

                                    </div>

                                    <span>
                                        {{ $student->name }}
                                        {{ $student->last_name }}
                                    </span>

                                </div>

                            </td>

                            <td>
                                {{ $student->grade_name }}
                                {{ $student->group_name }}
                            </td>

                            <td>

                                @if ($pending)

                                    <span class="pill no">
                                        Pendiente
                                    </span>

                                @else

                                    <span class="pill ok">
                                        Registrado
                                    </span>

                                @endif

                            </td>

                            <td>

                                <a class="group-action"
                                   href="{{ route('teacher.tracking.create', ['group_id' => $student->group_id]) }}#student-{{ $student->id }}">

                                    {{ $pending ? 'Registrar' : 'Ver / editar' }}

                                </a>

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

        <p id="noResults"
           class="mut"
           style="padding:16px"
           hidden>

            No se encontraron estudiantes.

        </p>

    @endif

</div>

<script>

    document.getElementById('q').addEventListener(
        'input',
        function () {

            const query = this.value.toLowerCase().trim();

            const rows = document.querySelectorAll(
                'tr[data-name]'
            );

            let visible = 0;

            rows.forEach(function (row) {

                const matches = row.dataset.name.includes(query);

                row.hidden = !matches;

                if (matches) visible++;

            });

            const empty = document.getElementById('noResults');

            if (empty) {
                empty.hidden = visible !== 0;
            }

        }
    );

</script>

@endsection