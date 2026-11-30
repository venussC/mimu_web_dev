@extends('layouts.admin')

@section('title', $title . ' · MIMU')

@section('page')

@include('teacher.communications.styles')

<style>

    .sup-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
        margin-bottom: 22px;
    }

    .sup-search {
        width: 100%;
        max-width: 420px;
        padding: 13px 16px;
        border: 1px solid #E0E4E9;
        border-radius: 11px;
        background: #FFFFFF;
        color: #15243F;
        font: inherit;
        box-sizing: border-box;
    }

    .sup-card {
        background: #FFFFFF;
        border: 1px solid #EAE7E2;
        border-radius: 18px;
        padding: 22px;
        margin-bottom: 17px;
    }

    .sup-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 15px;
        flex-wrap: wrap;
    }

    .sup-header h3 {
        color: #15243F;
        margin: 0 0 8px;
    }

    .sup-subtitle {
        color: #687386;
        font-size: 13px;
    }

    .sup-details {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        margin-top: 18px;
    }

    .sup-detail {
        background: #FBF6F0;
        padding: 14px;
        border-radius: 11px;
        overflow-wrap: anywhere;
    }

    .sup-detail-label {
        display: block;
        color: #A65330;
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .sup-detail-value {
        color: #15243F;
        font-size: 14px;
        font-weight: 600;
    }

    .sup-description {
        color: #475569;
        font-size: 14px;
        line-height: 1.7;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        margin: 17px 0 0;
    }

    .sup-score {
        font-size: 25px;
        font-weight: 800;
        color: #15243F;
    }

    .sup-empty {
        text-align: center;
        background: #FFFFFF;
        border: 1px dashed #CBD5E1;
        border-radius: 18px;
        padding: 45px 20px;
        color: #687386;
    }

    @media (max-width: 750px) {

        .sup-details {
            grid-template-columns: 1fr;
        }

    }

</style>

<div class="mc-head">

    <div>

        <h1>{{ $title }}</h1>

        <p>
            Información académica de toda la institución.
        </p>

    </div>

    <a class="mc-btn mc-secondary"
       href="{{ route('admin.academic.index') }}">

        &larr; Volver a Académico

    </a>

</div>

<div class="sup-toolbar">

    <input
        type="search"
        id="academicSearch"
        class="sup-search"
        placeholder="Buscar en esta página..."
        aria-label="Buscar registros académicos"
    >

    <span class="sup-subtitle">

        {{ $items->total() }} registros encontrados

    </span>

</div>

@php

    $statuses = [
        'DRAFT' => 'Borrador',
        'PUBLISHED' => 'Publicado',
        'SCHEDULED' => 'Programado',
        'CLOSED' => 'Cerrado',
        'CANCELLED' => 'Cancelado'
    ];

@endphp

@forelse($items as $item)

    <article class="sup-card academic-record">

        <div class="sup-header">

            <div>

                <h3>{{ $item->title }}</h3>

                <div class="sup-subtitle">

                    {{ $item->subject_name }}

                    ·

                    {{ $item->grade_name }}
                    {{ $item->group_name }}

                </div>

            </div>

            @if($module === 'tareas')

                <span class="mc-pill
                    {{ strtolower($item->publication_status) }}">

                    {{
                        $statuses[$item->publication_status]
                        ?? $item->publication_status
                    }}

                </span>

            @elseif($module === 'calificaciones')

                <span class="mc-pill
                    {{ $item->published_at
                        ? 'published'
                        : 'draft' }}">

                    {{ $item->published_at
                        ? 'Publicado'
                        : 'Borrador' }}

                </span>

            @endif

        </div>

        <div class="sup-details">

            <div class="sup-detail">

                <span class="sup-detail-label">
                    Docente responsable de la evaluación o tarea
                </span>

                <span class="sup-detail-value">

                    {{ $item->teacher_name }}
                    {{ $item->teacher_last_name }}

                </span>

            </div>

            <div class="sup-detail">

                <span class="sup-detail-label">
                    Grupo
                </span>

                <span class="sup-detail-value">

                    {{ $item->grade_name }}
                    {{ $item->group_name }}

                </span>

            </div>

            <div class="sup-detail">

                <span class="sup-detail-label">
                    Materia
                </span>

                <span class="sup-detail-value">

                    {{ $item->subject_name }}

                </span>

            </div>


            {{-- INFORMACIÓN DE TAREAS --}}

            @if($module === 'tareas')

                <div class="sup-detail">

                    <span class="sup-detail-label">
                        Fecha de entrega
                    </span>

                    <span class="sup-detail-value">

                        {{
                            $item->due_at
                            ? \Illuminate\Support\Carbon::parse(
                                $item->due_at
                              )->setTimezone('America/Panama')
                               ->format('d/m/Y h:i A')
                            : 'Sin fecha'
                        }}

                    </span>

                </div>

            @endif


            {{-- INFORMACIÓN DE EVALUACIONES --}}

            @if($module === 'evaluaciones')

                <div class="sup-detail">

                    <span class="sup-detail-label">
                        Fecha de evaluación
                    </span>

                    <span class="sup-detail-value">

                        {{
                            \Illuminate\Support\Carbon::parse(
                                $item->assessment_date
                            )->format('d/m/Y')
                        }}

                    </span>

                </div>

                <div class="sup-detail">

                    <span class="sup-detail-label">
                        Puntuación máxima
                    </span>

                    <span class="sup-detail-value">

                        {{ $item->max_score }}

                    </span>

                </div>

            @endif


            {{-- INFORMACIÓN DE CALIFICACIONES --}}

            @if($module === 'calificaciones')

                <div class="sup-detail">

                    <span class="sup-detail-label">
                        Estudiante
                    </span>

                    <span class="sup-detail-value">

                        {{ $item->student_name }}
                        {{ $item->student_last_name }}

                    </span>

                </div>

                <div class="sup-detail">

                    <span class="sup-detail-label">
                        Calificación obtenida
                    </span>

                    <span class="sup-score">

                        {{ number_format($item->score, 2) }}

                        /

                        {{ number_format($item->max_score, 2) }}

                    </span>

                </div>

                <div class="sup-detail">

                    <span class="sup-detail-label">
                        Fecha de publicación
                    </span>

                    <span class="sup-detail-value">

                        {{
                            $item->published_at
                            ? \Illuminate\Support\Carbon::parse(
                                $item->published_at
                              )->setTimezone('America/Panama')
                               ->format('d/m/Y h:i A')
                            : 'Pendiente de publicar'
                        }}

                    </span>

                </div>

            @endif

        </div>

        @if($module === 'calificaciones')

            <p class="sup-description"><strong>Observaciones:</strong> {{ $item->comment ?: 'Sin observaciones.' }}</p>

        @else

            <p class="sup-description">{{ $item->description ?? '' }}</p>

        @endif

    </article>

@empty

    <div class="sup-empty">

        <h3>No hay registros disponibles</h3>

        <p>
            Los registros aparecerán cuando los docentes
            incorporen información académica.
        </p>

    </div>

@endforelse

<div id="noSearchResults"
     class="sup-empty"
     style="display:none;">

    <h3>No se encontraron coincidencias</h3>

    <p>Intenta realizar otra búsqueda.</p>

</div>

{{ $items->links() }}

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const search = document.getElementById('academicSearch');

        const records = document.querySelectorAll(
            '.academic-record'
        );

        const empty = document.getElementById(
            'noSearchResults'
        );

        function normalize(value) {

            return value
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '');

        }

        search.addEventListener('input', function () {

            const query = normalize(search.value.trim());

            let visible = 0;

            records.forEach(function (record) {

                const matches = normalize(
                    record.textContent
                ).includes(query);

                record.style.display = matches ? '' : 'none';

                if (matches) {
                    visible++;
                }

            });

            empty.style.display =
                records.length > 0 && visible === 0
                    ? 'block'
                    : 'none';

        });

    });

</script>

@endsection