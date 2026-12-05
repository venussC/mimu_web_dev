@extends('layouts.teacher')

@section('title', 'Editar tarea · MIMU')

@section('page')

<div class="ttl">

    <h1>Editar tarea</h1>

    <p>
        Actualiza la información de la actividad.
    </p>

</div>

@include('partials.flash')

<form method="POST"
      action="{{ route('teacher.tasks.update', $task->id) }}">

    @csrf
    @method('PUT')

    <div class="academic-panel">

        <h3>Información de la tarea</h3>

        <div class="academic-field">

            <label for="title">
                Título
            </label>

            <input name="title"
                   id="title"
                   maxlength="200"
                   value="{{ old('title', $task->title) }}"
                   required>

        </div>

        <div class="academic-field">

            <label for="description">
                Descripción e instrucciones
            </label>

            <textarea name="description"
                      id="description"
                      maxlength="5000"
                      required>{{ old('description', $task->description) }}</textarea>

        </div>

        <div class="academic-field">

            <label for="due_at">
                Fecha y hora de entrega
            </label>

            <input type="datetime-local"
                   name="due_at"
                   id="due_at"
                   value="{{ old('due_at', $task->due_at ? \Carbon\Carbon::parse($task->due_at)->timezone($timezone)->format('Y-m-d\TH:i') : '') }}"
                   required>

        </div>

    </div>

    <div class="academic-help">

        Los cambios no eliminarán los estudiantes
        asignados ni sus registros de entrega.

        Si la tarea está publicada, los tutores podrán
        consultar la información actualizada.

    </div>

    <div class="academic-actions">

        <button type="submit" class="btn">

            Guardar cambios

        </button>

        <a class="btn alt"
           href="{{ route('teacher.tasks.show', $task->id) }}">

            Cancelar

        </a>

    </div>

</form>

@endsection