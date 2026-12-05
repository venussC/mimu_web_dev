@extends('layouts.teacher')

@section('title', 'Inicio · MIMU')

@section('page')

<style>

    .teacher-dashboard-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
        margin-bottom: 26px;
    }

    .teacher-stat {
        display: flex;
        flex-direction: column;
        gap: 18px;
        padding: 22px;
        background: #fff;
        border: 1px solid #eae7e2;
        border-radius: 18px;
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .teacher-stat:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 24px rgba(21, 36, 63, .08);
    }

    .teacher-stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .teacher-stat-icon {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #ffeadc;
        color: #b85d38;
        border-radius: 14px;
    }

    .teacher-stat-icon svg {
        width: 25px;
        height: 25px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .teacher-stat-number {
        font-size: 2.2rem;
        font-weight: 800;
        color: #15243f;
    }

    .teacher-stat h3 {
        color: #15243f;
        margin: 0;
        font-size: 1rem;
    }

    .teacher-stat-link {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        background: #fff0e7;
        color: #a65330 !important;
        padding: 12px 14px;
        border-radius: 10px;
        text-decoration: none !important;
        font-size: .82rem;
        font-weight: 600;
        margin-top: auto;
        transition: background .2s ease;
    }

    .teacher-stat-link:hover {
        background: #ffdbca;
    }

    .teacher-stat-link:focus-visible {
        outline: 2px solid #15243f;
        outline-offset: 3px;
    }

    .teacher-stat-link.disabled {
        opacity: .65;
        cursor: default;
    }

    .teacher-section {
        margin-bottom: 24px;
    }

    .teacher-section h3 {
        color: #15243f;
    }

    .teacher-groups {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
        margin-top: 18px;
    }

    .teacher-group {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 16px;
        background: #fff8f3;
        border: 1px solid #ffeadc;
        border-radius: 14px;
    }

    .teacher-group h4 {
        color: #15243f;
        margin: 0 0 5px;
        font-size: .95rem;
    }

    .teacher-group p {
        color: #777;
        font-size: .85rem;
        margin: 0;
    }

    .teacher-pending {
        margin-top: 18px;
        overflow-x: auto;
    }

    .teacher-empty {
        padding: 20px;
        background: #faf7f2;
        border-radius: 12px;
        margin-top: 15px;
        color: #777;
        font-size: .9rem;
    }

    .teacher-quick-actions {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 20px;
    }

    @media (max-width: 1100px) {
        .teacher-dashboard-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 550px) {
        .teacher-dashboard-grid,
        .teacher-groups {
            grid-template-columns: 1fr;
        }
    }

</style>

<div class="ttl">

    <h1>¡Bienvenid@, {{ $teacherName }}!</h1>

    <p>Resumen de tu actividad docente en MIMU</p>

</div>

<div class="teacher-dashboard-grid">

    {{-- ESTUDIANTES --}}

    <div class="teacher-stat">

        <div class="teacher-stat-top">

            <div class="teacher-stat-icon">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M22 10L12 4 2 10l10 6 10-6z"/>
                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    <path d="M22 10v6"/>
                </svg>

            </div>

            <span class="teacher-stat-number">
                {{ $studentsCount }}
            </span>

        </div>

        <h3>Estudiantes</h3>

        <a class="teacher-stat-link"
           href="{{ url('docente/grupo') }}">

            <span>Ver estudiantes</span>
            <span aria-hidden="true">→</span>

        </a>

    </div>

    {{-- GRUPOS ASIGNADOS --}}

    <div class="teacher-stat">

        <div class="teacher-stat-top">

            <div class="teacher-stat-icon">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="9" cy="7" r="3"/>
                    <path d="M3 21v-3a6 6 0 0 1 12 0v3"/>
                    <path d="M16 4a3 3 0 0 1 0 6"/>
                    <path d="M18 14a5 5 0 0 1 3 5v2"/>
                </svg>

            </div>

            <span class="teacher-stat-number">
                {{ $groupsCount }}
            </span>

        </div>

        <h3>Grupos asignados</h3>

        <a class="teacher-stat-link"
           href="#mis-grupos">

            <span>Ver mis grupos</span>
            <span aria-hidden="true">→</span>

        </a>

    </div>

    {{-- SEGUIMIENTO DIARIO --}}

    <div class="teacher-stat">

        <div class="teacher-stat-top">

            <div class="teacher-stat-icon">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="5" y="4" width="14" height="17" rx="2"/>
                    <rect x="9" y="2" width="6" height="4" rx="1"/>
                    <path d="m8 13 3 3 5-6"/>
                </svg>

            </div>

            <span class="teacher-stat-number">
                {{ $pendingStudents->count() }}
            </span>

        </div>

        <h3>Seguimientos pendientes</h3>

        <a class="teacher-stat-link"
           href="{{ url('docente/seguimiento') }}">

            <span>Registrar seguimiento</span>
            <span aria-hidden="true">→</span>

        </a>

    </div>

    {{-- TAREAS PENDIENTES --}}

    <div class="teacher-stat">

        <div class="teacher-stat-top">

            <div class="teacher-stat-icon">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 3h6a2 2 0 0 1 2 2v16"/>
                    <path d="M20 3h-6a2 2 0 0 0-2 2"/>
                    <path d="M4 3v16h6l2 2 2-2h6V3"/>
                </svg>

            </div>

            <span class="teacher-stat-number">
                {{ $pendingTasksCount }}
            </span>

        </div>

        <h3>Tareas pendientes de entrega</h3>

        <a class="teacher-stat-link"
   href="{{ route('teacher.academic.index') }}">

    <span>Gestionar tareas</span>
    <span aria-hidden="true">→</span>

</a>

    </div>

</div>

{{-- GRUPOS DEL DOCENTE --}}

<div class="box teacher-section" id="mis-grupos">

    <h3>Mis grupos asignados</h3>

    <p class="mut">
        Consulta los grupos y materias que tienes asignados.
    </p>

    @if ($groups->isNotEmpty())

        <div class="teacher-groups">

            @foreach ($groups as $group)

                <div class="teacher-group">

                    <div class="teacher-stat-icon">

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="13" rx="2"/>
                            <path d="M12 16v5M8 21h8"/>
                            <path d="M7 12l4-4 3 3 3-4"/>
                        </svg>

                    </div>

                    <div>

                        <h4>{{ $group->name }}</h4>

                        <p>{{ $group->subjects }}</p>

                    </div>

                </div>

            @endforeach

        </div>

    @else

        <div class="teacher-empty">
            No tienes grupos asignados actualmente.
        </div>

    @endif

</div>

{{-- SEGUIMIENTOS PENDIENTES --}}

<div class="box teacher-section">

    <h3>Pendientes de hoy</h3>

    <p class="mut">
        Estudiantes pendientes de completar su registro diario.
    </p>

    @if ($pendingStudents->isNotEmpty())

        <div class="tw teacher-pending">

            <table>

                <thead>

                    <tr>
                        <th>Estudiante</th>
                        <th>Grupo</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>

                </thead>

                <tbody>

                    @foreach ($pendingStudents as $student)

                        <tr>

                            <td class="l">
                                {{ $student->name }}
                                {{ $student->last_name }}
                            </td>

                            <td>
                                {{ $student->grade_name }}
                                {{ $student->group_name }}
                            </td>

                            <td>
                                <span class="pill no">
                                    Pendiente
                                </span>
                            </td>

                            <td>
                               <a class="act"
   href="{{ route('teacher.tracking.create', ['group_id' => $student->group_id]) }}#student-{{ $student->id }}">
    Registrar
</a>
                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    @else

        <div class="teacher-empty">
            @if ($studentsCount === 0)
                No tienes estudiantes asignados actualmente.
            @else
                No hay estudiantes pendientes de registrar hoy.
            @endif
        </div>

    @endif

</div>

{{-- ACCESOS RAPIDOS --}}

<div class="box teacher-section">

    <h3>Accesos rápidos</h3>

    <p class="mut">
        Gestiona tus actividades y registros escolares.
    </p>

    <div class="teacher-quick-actions">

        <a class="btn"
           href="{{ url('docente/grupo') }}">
            Ver mis estudiantes
        </a>

        <a class="btn"
           href="{{ url('docente/seguimiento') }}">
            Registrar seguimiento diario
        </a>

    </div>

</div>

@endsection