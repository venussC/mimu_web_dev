
@extends('layouts.panel')

@section('menu')

    <a href="{{ route('admin.home') }}"
       class="{{ request()->is('admin') ? 'on' : '' }}">

        Inicio

    </a>

    <a href="{{ route('admin.students.index') }}"
       class="{{ request()->is('admin/estudiantes*') ? 'on' : '' }}">

        Estudiantes

    </a>

    <a href="{{ route('admin.teachers.index') }}"
       class="{{ request()->is('admin/docentes*') ? 'on' : '' }}">

        Docentes

    </a>

    <a href="{{ route('admin.guardians.index') }}"
       class="{{ request()->is('admin/tutores*') ? 'on' : '' }}">

        Padres/tutores

    </a>

    <a href="{{ route('admin.links.index') }}"
       class="{{ request()->is('admin/vinculaciones*') ? 'on' : '' }}">

        Vinculaciones

    </a>

    <a href="{{ route('admin.academic.index') }}"
       class="{{ request()->is('admin/academico*') ? 'on' : '' }}">

        Académico

    </a>

    <a href="{{ route('admin.tracking.index') }}"
       class="{{ request()->is('admin/seguimiento*') ? 'on' : '' }}">

        Seguimiento diario

    </a>

    <a href="{{ route('admin.communications.index', [
            'module' => 'avisos'
       ]) }}"
       class="{{ request()->is('admin/avisos*') ? 'on' : '' }}">

        Avisos

    </a>

    <a href="{{ route('admin.communications.index', [
            'module' => 'calendario'
       ]) }}"
       class="{{ request()->is('admin/calendario*') ? 'on' : '' }}">

        Calendario

    </a>

    <a href="{{ route('admin.communications.index', [
            'module' => 'mensajes'
       ]) }}"
       class="{{ request()->is('admin/mensajes*') ? 'on' : '' }}">

        Mensajes

    </a>

@endsection

@section('main')

    @yield('page')

@endsection
