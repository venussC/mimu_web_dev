
@extends('layouts.admin')

@section('title', 'Estudiantes · MIMU')

@section('page')
<div class="ttl">
    <h1>Estudiantes</h1>
    <p>{{ $students->count() }} estudiantes registrados</p>
</div>

<div class="two">
    <div class="box">
        <h3>Estudiantes matriculados</h3>

        @if ($students->isEmpty())
            <p class="mut">
                Todavía no hay estudiantes registrados.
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
