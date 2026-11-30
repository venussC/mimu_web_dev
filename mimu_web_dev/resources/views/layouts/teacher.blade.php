@extends('layouts.panel')

@section('menu')

    <a href="{{ url('docente') }}"
       class="{{ request()->is('docente') ? 'on' : '' }}">
        Inicio
    </a>

    <a href="{{ url('docente/grupo') }}"
       class="{{ request()->is('docente/grupo*') ? 'on' : '' }}">
        Mi grupo
    </a>

    <a href="{{ url('docente/seguimiento') }}"
       class="{{ request()->is('docente/seguimiento*') ? 'on' : '' }}">
        Seguimiento diario
    </a>

    <a href="{{ url('docente/academico') }}"
       class="{{ request()->is('docente/academico*') ? 'on' : '' }}">
        Académico
    </a>

    <a href="{{ route('teacher.communications.index', ['module' => 'avisos']) }}"
       class="{{ request()->is('docente/avisos*') ? 'on' : '' }}">
        Avisos
    </a>

    <a href="{{ route('teacher.communications.index', ['module' => 'calendario']) }}"
       class="{{ request()->is('docente/calendario*') ? 'on' : '' }}">
        Calendario
    </a>

    <a href="{{ route('teacher.communications.index', ['module' => 'mensajes']) }}"
       class="{{ request()->is('docente/mensajes*') ? 'on' : '' }}">
        Mensajes
    </a>

@endsection

@section('main')
    @yield('page')
@endsection