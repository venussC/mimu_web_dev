@extends('layouts.admin')

@section('title', 'Vinculaciones · MIMU')

@section('page')

<div class="ttl">
    <h1>Vincular estudiante con padre/tutor</h1>
    <p>Selecciona un estudiante y un padre/tutor para asociarlos</p>
</div>

<form method="POST"
      action="{{ route('admin.links.store') }}">

    @csrf

    <div class="link-grid">

        <div class="box">

            <h3>Estudiantes disponibles</h3>

            @forelse ($unlinkedStudents as $student)

                <label class="pick">
                    <input type="radio"
                           name="student_id"
                           value="{{ $student->id }}"
                           @checked(old('student_id') == $student->id)>

                    <span>
                        {{ $student->name }}
                        {{ $student->last_name }}
                    </span>
                </label>

            @empty

                <p class="mut">
                    No hay estudiantes disponibles.
                </p>

            @endforelse

        </div>

        <div class="box">

            <label for="relationship">Parentesco</label>

            <select id="relationship" name="relationship">

                <option value="">Seleccionar</option>

                @foreach (['Madre', 'Padre', 'Tutor legal', 'Otro'] as $relationship)

                    <option value="{{ $relationship }}"
                        @selected(old('relationship') == $relationship)>
                        {{ $relationship }}
                    </option>

                @endforeach

            </select>

            <button class="btn"
                    type="submit"
                    style="margin-top:16px">

                Vincular

            </button>

        </div>

        <div class="box">

            <h3>Padres/tutores disponibles</h3>

            @forelse ($unlinkedGuardians as $guardian)

                <label class="pick">

                    <input type="radio"
                           name="guardian_id"
                           value="{{ $guardian->id }}"
                           @checked(old('guardian_id') == $guardian->id)>

                    <span>
                        {{ $guardian->name }}
                        {{ $guardian->last_name }}
                    </span>

                </label>

            @empty

                <p class="mut">
                    No hay padres/tutores disponibles.
                </p>

            @endforelse

        </div>

    </div>

</form>

@include('partials.flash')

<div class="tw" style="margin-top:24px">

    @if ($links->isEmpty())

        <p class="mut" style="padding:16px">
            Todavía no hay vinculaciones.
        </p>

    @else

        <table>

            <tr>
                <th>Estudiante</th>
                <th>Padre/tutor</th>
                <th>Parentesco</th>
                <th>Tipo</th>
                <th>Acción</th>
            </tr>

            @foreach ($links as $link)

                <tr>

                    <td class="l">
                        {{ $link->student_name }}
                    </td>

                    <td class="l">
                        {{ $link->guardian_name }}
                    </td>

                    <td>
                        {{ $link->relationship ?? '—' }}
                    </td>

                    <td>
                        {{ $link->is_primary ? 'Principal' : 'Secundario' }}
                    </td>

                    <td>

                        <form method="POST"
                              action="{{ route('admin.links.destroy', $link->id) }}"
                              onsubmit="return confirm('¿Deseas desvincular este tutor?')">

                            @csrf
                            @method('DELETE')

                            <button class="pill no" type="submit">
                                Desvincular
                            </button>

                        </form>

                    </td>

                </tr>

            @endforeach

        </table>

    @endif

</div>

@endsection