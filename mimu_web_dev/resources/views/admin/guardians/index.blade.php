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
            <p class="mut">Todavía no hay padres/tutores registrados.</p>
        @else
            <div class="tw">
                <table>
                    <tr><th>Nombre</th><th>Correo</th><th>Estudiante</th></tr>
                    @foreach ($guardians as $guardian)
                        <tr>
                            <td class="l">{{ $guardian->name }} {{ $guardian->last_name }}</td>
                            <td>{{ $guardian->email }}</td>
                            <td>
                                @if ($guardian->student_names)
                                    {{ $guardian->student_names }}
                                @else
                                    <span class="pill no">Sin vincular</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif
    </div>

    <form class="box" method="POST" action="{{ route('admin.guardians.store') }}" novalidate>
        @csrf
        <h3>Agregar padre/tutor</h3>

        <label for="name">Nombre</label>
        <input id="name" name="name" value="{{ old('name') }}" placeholder="Nombre">

        <label for="last_name">Apellido</label>
        <input id="last_name" name="last_name" value="{{ old('last_name') }}" placeholder="Apellido">

        <label for="email">Correo electrónico</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="correo@ejemplo.com">

        <p class="mut" style="font-size:.7rem;margin:10px 0 16px">
            Se le enviará una contraseña temporal a su correo electrónico.
            La vinculación con el estudiante se hace en el apartado "Vinculaciones".
        </p>

        <button class="btn" type="submit">Crear cuenta</button>
        @include('partials.flash')
    </form>
</div>
@endsection