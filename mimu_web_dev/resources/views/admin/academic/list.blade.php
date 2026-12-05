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

    /* FILTROS DE ARCHIVADO */

    .sup-archive-tabs {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin: 22px 0 12px;
    }

    .sup-archive-tab {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 12px 17px;
        border: 1px solid #E0E4E9;
        border-radius: 11px;
        background: #FFFFFF;
        color: #15243F;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        transition: .2s;
    }

    .sup-archive-tab:hover {
        background: #F1F4F7;
    }

    .sup-archive-tab.active {
        background: #15243F;
        border-color: #15243F;
        color: #FFFFFF;
    }

    .sup-tab-count {
        background: #EEF0F3;
        color: #15243F;
        border-radius: 6px;
        padding: 3px 7px;
        font-size: 12px;
    }

    .sup-archive-tab.active .sup-tab-count {
        background: rgba(255,255,255,.13);
        color: #FFFFFF;
    }

    .sup-archive-help {
        color: #687386;
        font-size: 13px;
        margin-bottom: 24px;
        line-height: 1.6;
    }

    /* CONTADORES */

    .sup-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 15px;
        margin-bottom: 22px;
    }

    .sup-stat {
        background: #FFFFFF;
        border: 1px solid #EAE7E2;
        border-radius: 16px;
        padding: 20px;
    }

    .sup-stat span {
        display: block;
        font-size: 13px;
        color: #687386;
        margin-bottom: 9px;
    }

    .sup-stat strong {
        color: #15243F;
        font-size: 28px;
    }

    .sup-stat.green strong {
        color: #397D5A;
    }

    /* ESTADO ARCHIVADO */

    .sup-badges {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .sup-archived-badge {
        background: #E9EDF2;
        color: #64748B;
        border-radius: 8px;
        padding: 7px 11px;
        font-size: 12px;
        font-weight: 600;
    }

    .sup-archived-info {
        background: #F0F3F7;
        border: 1px solid #E1E6ED;
        border-radius: 11px;
        padding: 14px;
        color: #64748B;
        font-size: 13px;
        line-height: 1.6;
        margin-top: 17px;
    }

    /* CUMPLIMIENTO DE TAREAS */

    .sup-progress-panel {
        margin-top: 20px;
        padding-top: 17px;
        border-top: 1px solid #EAE7E2;
    }

    .sup-progress-title {
        font-weight: 700;
        color: #15243F;
        font-size: 14px;
        margin-bottom: 13px;
    }

    .sup-delivery-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    .sup-delivery-box {
        background: #F7F8FA;
        border-radius: 11px;
        padding: 14px;
    }

    .sup-delivery-box strong {
        display: block;
        color: #15243F;
        font-size: 23px;
        margin-bottom: 5px;
    }

    .sup-delivery-box span {
        font-size: 12px;
        color: #687386;
    }

    .sup-delivery-box.completed {
        background: #E8F5ED;
    }

    .sup-delivery-box.completed strong {
        color: #397D5A;
    }

    .sup-delivery-box.pending {
        background: #FFF3E5;
    }

    .sup-delivery-box.pending strong {
        color: #A66B28;
    }

    .sup-progress-track {
        height: 8px;
        background: #EAE7E2;
        border-radius: 10px;
        overflow: hidden;
        margin-top: 16px;
    }

    .sup-progress-fill {
        height: 100%;
        background: #69AF8B;
        border-radius: 10px;
    }

    .sup-progress-caption {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        font-size: 12px;
        color: #687386;
        margin-top: 8px;
    }

    .sup-readonly {
        color: #687386;
        font-size: 12px;
        margin-top: 14px;
    }

    @media (max-width: 750px) {

        .sup-details,
        .sup-stats,
        .sup-delivery-grid {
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

{{-- FILTROS EXCLUSIVOS DE TAREAS --}}

@if($module === 'tareas')

    @php

        $currentArchive = $archive ?? 'active';

        $archiveTabs = [
            'active' => [
                'label' => 'Activas',
                'count' => $activeCount ?? 0
            ],
            'archived' => [
                'label' => 'Archivadas',
                'count' => $archivedCount ?? 0
            ],
            'all' => [
                'label' => 'Todas',
                'count' => $totalCount ?? 0
            ]
        ];

    @endphp

    <div class="sup-archive-tabs">

        @foreach($archiveTabs as $key => $tab)

            <a href="{{ request()->fullUrlWithQuery([
                'archive' => $key,
                'page' => 1
            ]) }}"
               class="sup-archive-tab {{ $currentArchive === $key ? 'active' : '' }}">

                {{ $tab['label'] }}

                <span class="sup-tab-count">
                    {{ $tab['count'] }}
                </span>

            </a>

        @endforeach

    </div>

    <p class="sup-archive-help">

        @if($currentArchive === 'archived')

            Consulta el historial de tareas archivadas
            por los docentes y sus registros de cumplimiento.

        @elseif($currentArchive === 'all')

            Consulta todas las tareas de la institución,
            incluyendo las activas y archivadas.

        @else

            Supervisa las tareas activas y el cumplimiento
            académico de los estudiantes.

        @endif

    </p>

    <div class="sup-stats">

        <div class="sup-stat green">

            <span>Tareas activas</span>

            <strong>{{ $activeCount ?? 0 }}</strong>

        </div>

        <div class="sup-stat">

            <span>Tareas archivadas</span>

            <strong>{{ $archivedCount ?? 0 }}</strong>

        </div>

        <div class="sup-stat">

            <span>Total de tareas</span>

            <strong>{{ $totalCount ?? 0 }}</strong>

        </div>

    </div>

@endif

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

            <div class="sup-badges">

                @if($module === 'tareas')

                    @if(!empty($item->archived_at))

                        <span class="sup-archived-badge">
                            Archivada
                        </span>

                    @endif

                    <span class="mc-pill {{ strtolower($item->publication_status) }}">

                        {{
                            $statuses[$item->publication_status]
                            ?? $item->publication_status
                        }}

                    </span>

                @elseif($module === 'calificaciones')

                    <span class="mc-pill {{ $item->published_at ? 'published' : 'draft' }}">

                        {{ $item->published_at
                            ? 'Publicado'
                            : 'Borrador' }}

                    </span>

                @endif

            </div>

        </div>

        {{-- INFORMACIÓN DE ARCHIVADO --}}

        @if($module === 'tareas' && !empty($item->archived_at))

            <div class="sup-archived-info">

                <strong>Esta tarea está archivada.</strong>

                <br>

                Archivada el

                {{ \Illuminate\Support\Carbon::parse(
                    $item->archived_at
                )->setTimezone('America/Panama')
                 ->format('d/m/Y h:i A') }}

                <br>

                Su información y registros de cumplimiento
                se conservan para consulta institucional.

            </div>

        @endif

        <div class="sup-details">

            <div class="sup-detail">

                <span class="sup-detail-label">
                    Docente responsable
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

            <p class="sup-description">
                <strong>Observaciones:</strong>
                {{ $item->comment ?: 'Sin observaciones.' }}
            </p>

        @else

            <p class="sup-description">
                {{ $item->description ?? '' }}
            </p>

        @endif

        {{-- CUMPLIMIENTO EXCLUSIVO DE TAREAS --}}

        @if($module === 'tareas')

            @php

                $assigned = (int) $item->total_deliveries;

                $submitted = (int) $item->submitted_deliveries;

                $pending = (int) $item->pending_deliveries;

                $percentage = $assigned > 0
                    ? min(100, round(($submitted / $assigned) * 100))
                    : 0;

            @endphp

            <div class="sup-progress-panel">

                <div class="sup-progress-title">
                    Cumplimiento de la tarea
                </div>

                @if($item->publication_status === 'DRAFT')

                    <p class="sup-subtitle">

                        Esta tarea todavía no ha sido publicada.

                    </p>

                @else

                    <div class="sup-delivery-grid">

                        <div class="sup-delivery-box">

                            <strong>{{ $assigned }}</strong>

                            <span>Estudiantes asignados</span>

                        </div>

                        <div class="sup-delivery-box completed">

                            <strong>{{ $submitted }}</strong>

                            <span>Entregadas</span>

                        </div>

                        <div class="sup-delivery-box pending">

                            <strong>{{ $pending }}</strong>

                            <span>Pendientes</span>

                        </div>

                    </div>

                    @if($assigned > 0)

                        <div class="sup-progress-track"
                             role="progressbar"
                             aria-label="Cumplimiento de la tarea"
                             aria-valuenow="{{ $percentage }}"
                             aria-valuemin="0"
                             aria-valuemax="100">

                            <div class="sup-progress-fill"
                                 style="width: {{ $percentage }}%;">

                            </div>

                        </div>

                        <div class="sup-progress-caption">

                            <span>
                                {{ $submitted }} de {{ $assigned }}
                                entregadas
                            </span>

                            <strong>{{ $percentage }}%</strong>

                        </div>

                    @else

                        <p class="sup-subtitle">
                            No existen asignaciones individuales.
                        </p>

                    @endif

                @endif

                <p class="sup-readonly">

                    Consulta institucional en modo de solo lectura.
                    La gestión de tareas y entregas corresponde al docente.

                </p>

            </div>

        @endif

    </article>

@empty

    <div class="sup-empty">

        @if($module === 'tareas' && ($archive ?? 'active') === 'archived')

            <h3>No hay tareas archivadas</h3>

            <p>
                Las tareas aparecerán aquí cuando los docentes
                las archiven.
            </p>

        @elseif($module === 'tareas')

            <h3>No hay tareas disponibles</h3>

            <p>
                Puedes consultar otra categoría de tareas.
            </p>

        @else

            <h3>No hay registros disponibles</h3>

            <p>
                Los registros aparecerán cuando los docentes
                incorporen información académica.
            </p>

        @endif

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