@extends('layouts.admin')

@section('title', 'Vinculaciones · MIMU')

@section('page')
<div class="ttl">
    <h1>Vincular estudiante con padre/tutor</h1>
    <p>Selecciona un estudiante y un padre/tutor para asociarlos</p>
</div>

<form method="POST" action="{{ route('admin.links.store') }}" class="link-grid">
    @csrf

    <div class="box">
        <h3>Estudiante sin vincular</h3>
        @forelse ($unlinkedStudents as $student)
            <label class="pick">
                <input type="radio" name="student_id" value="{{ $student->id }}">
                <span>{{ $student->name }} {{ $student->last_name }}</span>
            </label>
        @empty
            <p class="mut">No hay estudiantes sin vincular.</p>
        @endforelse
    </div>

    <button class="btn link-btn" type="submit">
        <span aria-hidden="true">⇄</span>
        Vincular
    </button>

    <div class="box">
        <h3>Padres/tutores sin vincular</h3>
        @forelse ($unlinkedGuardians as $guardian)
            <label class="pick">
                <input type="radio" name="guardian_id" value="{{ $guardian->id }}">
                <span>{{ $guardian->name }} {{ $guardian->last_name }}</span>
            </label>
        @empty
            <p class="mut">No hay padres/tutores sin vincular.</p>
        @endforelse
    </div>
</form>

@include('partials.flash')

<div class="tw" style="margin-top:24px">
    @if ($links->isEmpty())
        <p class="mut" style="padding:16px">Todavía no hay vinculaciones.</p>
    @else
        <table>
            <tr><th>Estudiante</th><th>Padre / tutor</th><th></th></tr>
            @foreach ($links as $link)
                <tr>
                    <td class="l">{{ $link->student_name }}</td>
                    <td class="l">{{ $link->guardian_name }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.links.destroy', $link->id) }}">
                            @csrf
                            @method('DELETE')
                            <button class="pill no" type="submit">Desvincular</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </table>
    @endif
</div>
@endsection