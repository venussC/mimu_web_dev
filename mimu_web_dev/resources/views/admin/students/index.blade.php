
@extends('layouts.admin')

@section('title', 'Estudiantes · MIMU')

@section('page')
<div class="ttl">
    <h1>Estudiantes</h1>
    <p>Gestion de estudiantes y matriculas</p>
</div>

<div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:18px;">

    @foreach ([
        'ACTIVE' => ['Activos', $counts['active']],
        'INACTIVE' => ['Retirados', $counts['withdrawn']],
        'ALL' => ['Todos', $counts['total']]
    ] as $key => $item)

        <a href="{{ route('admin.students.index', ['view' => $key]) }}"
           style="flex:1;min-width:110px;padding:15px;border-radius:12px;text-decoration:none;border:1px solid #BDE3D4;background:{{ $filter === $key ? '#DDF4EB' : '#FFFFFF' }};color:#0D1934;">

            <div style="font-size:13px;">
                {{ $item[0] }}
            </div>

            <strong style="font-size:25px;color:#248D70;">
                {{ $item[1] }}
            </strong>

        </a>

    @endforeach

</div>

<div class="two">
    <div class="box">
        <h3>
            {{ match($filter) {
                'INACTIVE' => 'Estudiantes retirados',
                'ALL' => 'Todos los estudiantes',
                default => 'Estudiantes matriculados'
            } }}
        </h3>

        @if ($students->isEmpty())
            <p class="mut">
                No hay estudiantes en esta categoria.
            </p>
        @else
            <div class="tw">
                <table>
                    <tr>
                        <th>Nombre</th>
                        <th>Edad</th>
                        <th>Sexo</th>
                        <th>Grupo</th>
                        <th>Alergias/enfermedades</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>

                    @foreach ($students as $student)
                        <tr>
                            <td class="l">
                                {{ $student->name }}
                                {{ $student->last_name }}
                            </td>

                            <td>
                                {{ $student->age !== null
                                    ? $student->age.' años'
                                    : '—' }}
                            </td>

                            <td>
                                @if ($student->gender === 'MALE')
                                    Niño
                                @elseif ($student->gender === 'FEMALE')
                                    Niña
                                @else
                                    Sin registrar
                                @endif
                            </td>

                            <td>
                                {{ $student->group_name ?? '—' }}
                            </td>

                            <td>
                                {{ $student->allergies ?: 'Ninguna' }}
                            </td>

                            <td>
                                @if ($student->status === 'ACTIVE')
                                    <span style="color:#248D70;font-weight:600;">
                                        Activo
                                    </span>
                                @elseif ($student->status === 'INACTIVE' && $student->withdrawn_at)
                                    <span style="color:#B45309;font-weight:600;">
                                        Retirado
                                    </span>

                                    <div style="font-size:11px;margin-top:5px;">
                                        {{ \Carbon\Carbon::parse($student->withdrawn_at)->timezone('America/Panama')->format('d/m/Y') }}
                                    </div>

                                    <div style="font-size:11px;margin-top:4px;">
                                        {{ $student->withdrawal_reason }}
                                    </div>
                                @elseif ($student->status === 'GRADUATED')
                                    Graduado
                                @else
                                    Inactivo
                                @endif
                            </td>

                            <td>

                                @if ($student->status === 'ACTIVE')

                                    <button type="button"
                                        onclick="document.getElementById('withdraw-{{ $student->id }}').showModal()"
                                        style="background:#FFF0F0;color:#B91C1C;border:1px solid #FECACA;border-radius:8px;padding:8px 12px;cursor:pointer;font-weight:600;">
                                        Retirar
                                    </button>

                                    <dialog id="withdraw-{{ $student->id }}"
                                        style="width:90%;max-width:440px;border:1px solid #DCE5E0;border-radius:16px;padding:24px;background:#FFFFFF;color:#0D1934;">

                                        <h3>Retirar estudiante</h3>

                                        <p>
                                            {{ $student->name }}
                                            {{ $student->last_name }}
                                        </p>

                                        <p style="font-size:13px;line-height:1.6;">
                                            Se finalizara su matricula y se
                                            desactivaran las vinculaciones
                                            con sus tutores. Su historial
                                            academico se conservara.
                                        </p>

                                        <form method="POST"
                                            action="{{ route('admin.students.withdraw', ['student' => $student->id]) }}">

                                            @csrf
                                            @method('PATCH')

                                            <label>Motivo del retiro</label>

                                            <select name="withdrawal_reason"
                                                required
                                                style="width:100%;margin:8px 0 18px;">

                                                <option value="">
                                                    Selecciona un motivo
                                                </option>

                                                <option>Cambio de institucion educativa</option>
                                                <option>Mudanza a otra provincia</option>
                                                <option>Traslado a otro pais</option>
                                                <option>Motivos personales o familiares</option>
                                                <option>Otro motivo</option>

                                            </select>

                                            <div style="display:flex;gap:10px;justify-content:flex-end;">

                                                <button type="button"
                                                    onclick="this.closest('dialog').close()"
                                                    style="padding:10px;border:1px solid #DCE5E0;border-radius:8px;background:white;cursor:pointer;">
                                                    Cancelar
                                                </button>

                                                <button type="submit"
                                                    style="background:#B91C1C;color:white;border:0;border-radius:8px;padding:10px;cursor:pointer;">
                                                    Confirmar retiro
                                                </button>

                                            </div>

                                        </form>

                                    </dialog>

                                @elseif ($student->status === 'INACTIVE' && $student->withdrawn_at)

                                    <button type="button"
                                        onclick="document.getElementById('reinstate-{{ $student->id }}').showModal()"
                                        style="background:#EAF8F3;color:#248D70;border:1px solid #BDE3D4;border-radius:8px;padding:8px 12px;cursor:pointer;font-weight:600;">
                                        Reincorporar
                                    </button>

                                    <dialog id="reinstate-{{ $student->id }}"
                                        style="width:90%;max-width:440px;border:1px solid #DCE5E0;border-radius:16px;padding:24px;background:#FFFFFF;color:#0D1934;">

                                        <h3>Reincorporar estudiante</h3>

                                        <p>
                                            {{ $student->name }}
                                            {{ $student->last_name }}
                                        </p>

                                        <p style="font-size:13px;line-height:1.6;">
                                            Selecciona su nuevo grupo.
                                            Despues deberas vincular nuevamente
                                            a sus padres o tutores.
                                        </p>

                                        <form method="POST"
                                            action="{{ route('admin.students.reinstate', ['student' => $student->id]) }}">

                                            @csrf
                                            @method('PATCH')

                                            <label>Grupo asignado</label>

                                            <select name="group_id"
                                                required
                                                style="width:100%;margin:8px 0 18px;">

                                                <option value="">
                                                    Selecciona un grupo
                                                </option>

                                                @foreach ($groups as $group)
                                                    <option value="{{ $group->id }}">
                                                        {{ $group->name }}
                                                    </option>
                                                @endforeach

                                            </select>

                                            <div style="display:flex;gap:10px;justify-content:flex-end;">

                                                <button type="button"
                                                    onclick="this.closest('dialog').close()"
                                                    style="padding:10px;border:1px solid #DCE5E0;border-radius:8px;background:white;cursor:pointer;">
                                                    Cancelar
                                                </button>

                                                <button type="submit"
                                                    style="background:#248D70;color:white;border:0;border-radius:8px;padding:10px;cursor:pointer;">
                                                    Confirmar reincorporacion
                                                </button>

                                            </div>

                                        </form>

                                    </dialog>

                                @else
                                    -
                                @endif

                            </td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif
    </div>

    <form class="box"
          method="POST"
          action="{{ route('admin.students.store') }}"
          novalidate>

        @csrf

        <h3>Agregar estudiante</h3>

        <label for="name">Nombre</label>
        <input id="name"
               name="name"
               value="{{ old('name') }}"
               placeholder="Nombre">

        <label for="last_name">Apellido</label>
        <input id="last_name"
               name="last_name"
               value="{{ old('last_name') }}"
               placeholder="Apellido">

        <label for="birth_date">Fecha de nacimiento</label>
        <input id="birth_date"
               name="birth_date"
               type="date"
               value="{{ old('birth_date') }}"
               max="{{ $maxBirthDate }}">

        <label for="gender">Sexo del estudiante</label>

        <select id="gender" name="gender" required>

            <option value="">
                Selecciona una opción
            </option>

            <option value="MALE"
                    @selected(old('gender') === 'MALE')>
                Niño
            </option>

            <option value="FEMALE"
                    @selected(old('gender') === 'FEMALE')>
                Niña
            </option>

        </select>

        <label for="group_id">Grupo asignado</label>

        <select id="group_id" name="group_id">
            <option value="">Selecciona un grupo</option>

            @foreach ($groups as $group)
                <option value="{{ $group->id }}"
                        @selected(old('group_id') == $group->id)>
                    {{ $group->name }}
                </option>
            @endforeach
        </select>

        <label for="allergies">Alergias</label>

        <input id="allergies"
               name="allergies"
               value="{{ old('allergies') }}"
               placeholder="Ninguna">

        <label for="relevant_conditions">
            Enfermedades o condiciones relevantes
        </label>

        <input id="relevant_conditions"
               name="relevant_conditions"
               value="{{ old('relevant_conditions') }}"
               placeholder="Ninguna">

        <p style="margin:16px 0 0">
            <button class="btn" type="submit">
                Agregar estudiante
            </button>
        </p>

        @include('partials.flash')

    </form>
</div>
@endsection
