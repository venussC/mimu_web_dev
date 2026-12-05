@extends('layouts.admin')

@section('title', 'Padres/tutores · MIMU')

@section('page')

<div class="ttl">
    <h1>Padres/tutores</h1>
    <p>{{ $guardians->count() }} cuentas registradas</p>
</div>

<div class="two">

    <div class="box">

        @if ($guardians->isEmpty())

            <p class="mut">
                Todavía no hay padres/tutores registrados.
            </p>

        @else

            <div class="tw">

                <table>

                    <tr>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Estudiantes</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>

                    @foreach ($guardians as $guardian)

                        <tr>

                            <td class="l">
                                {{ $guardian->name }}
                                {{ $guardian->last_name }}
                            </td>

                            <td>{{ $guardian->email }}</td>

                            <td>
                                @if ($guardian->student_names)

                                    {{ $guardian->student_names }}

                                @else

                                    <span class="pill no">
                                        Sin vincular
                                    </span>

                                @endif
                            </td>

                            <td>

                                @if ($guardian->must_change_password)

                                    <span class="pill no">
                                        Primer ingreso pendiente
                                    </span>

                                @elseif (!$guardian->terms_accepted)

                                    <span class="pill no">
                                        Términos pendientes
                                    </span>

                                @else

                                    <span class="pill">
                                        Activada
                                    </span>

                                @endif

                            </td>


                            <td>
                                @if ($guardian->active_links > 0)

                                    <button type="button"
                                        onclick="if(confirm('Este tutor tiene estudiantes vinculados. Debes desvincularlos antes de eliminar su cuenta. Deseas ir a Vinculaciones?')) { window.location.href = this.dataset.url; }"
                                        data-url="{{ route('admin.links.index') }}"
                                        style="background:#FFF0F0;color:#B91C1C;border:1px solid #FECACA;border-radius:8px;padding:8px 12px;cursor:pointer;font-weight:600;">
                                        Eliminar
                                    </button>

                                @else

                                    <form method="POST"
                                        action="{{ route('admin.guardians.destroy', ['guardian' => $guardian->id]) }}"
                                        onsubmit="return confirm('Deseas eliminar esta cuenta? El tutor perdera el acceso a MIMU. Los estudiantes y sus registros escolares se conservaran.');">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                            style="background:#FFF0F0;color:#B91C1C;border:1px solid #FECACA;border-radius:8px;padding:8px 12px;cursor:pointer;font-weight:600;">
                                            Eliminar
                                        </button>

                                    </form>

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
          action="{{ route('admin.guardians.store') }}"
          novalidate>

        @csrf

        <h3>Agregar padre/tutor</h3>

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

        <label for="email">Correo electrónico</label>

        <input id="email"
               name="email"
               type="email"
               value="{{ old('email') }}"
               placeholder="correo@ejemplo.com">

        <label for="phone">Teléfono (opcional)</label>

        <input id="phone"
               name="phone"
               type="tel"
               value="{{ old('phone') }}"
               placeholder="+507 6000-0000">

        <p class="mut"
           style="font-size:.7rem;margin:10px 0 16px">

            Se generará automáticamente una contraseña
            temporal para ingresar a MIMU Android.

            El padre/tutor deberá cambiarla durante
            su primer inicio de sesión.

            La vinculación con los estudiantes se realiza
            en el apartado "Vinculaciones".

        </p>

        <button class="btn" type="submit">
            Crear cuenta
        </button>

        @include('partials.flash')

    </form>

</div>

@endsection