@extends('layouts.teacher')

@section('title', 'Académico · MIMU')

@section('page')

<style>

    .academic-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
        margin-bottom: 26px;
    }

    .academic-card {
        display: flex;
        flex-direction: column;
        gap: 16px;
        padding: 22px;
        background: #fff;
        border: 1px solid #eae7e2;
        border-radius: 18px;
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .academic-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 24px rgba(21, 36, 63, .08);
    }

    .academic-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .academic-icon {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #ffeadc;
        color: #b85d38;
        border-radius: 14px;
        flex-shrink: 0;
    }

    .academic-icon svg {
        width: 25px;
        height: 25px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .academic-number {
        font-size: 2.2rem;
        font-weight: 800;
        color: #15243f;
    }

    .academic-card h3 {
        color: #15243f;
        margin: 0;
    }

    .academic-card p {
        color: #777;
        font-size: .88rem;
        margin: 0;
        line-height: 1.5;
    }

    .academic-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        background: #fff0e7;
        color: #a65330 !important;
        padding: 12px 14px;
        border-radius: 10px;
        text-decoration: none !important;
        font-size: .85rem;
        font-weight: 700;
        margin-top: auto;
    }

    .academic-link:hover {
        background: #ffdbca;
    }

    .academic-disabled {
        opacity: .65;
        cursor: default;
    }

    .academic-groups {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin-top: 20px;
    }

    .academic-group {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 18px;
        border: 1px solid #ffeadc;
        border-radius: 14px;
        background: #fff8f3;
    }

    .academic-group h4 {
        color: #15243f;
        margin: 0 0 6px;
    }

    .academic-group p {
        color: #777;
        margin: 0;
        font-size: .85rem;
    }

    @media (max-width: 1000px) {

        .academic-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

    }

    @media (max-width: 600px) {

        .academic-grid,
        .academic-groups {
            grid-template-columns: 1fr;
        }

    }

</style>

<div class="ttl">

    <h1>Académico</h1>

    <p>
        Gestiona las actividades académicas de tus estudiantes.
    </p>

</div>

<div class="academic-grid">

    {{-- TAREAS --}}

    <div class="academic-card">

        <div class="academic-card-top">

            <div class="academic-icon">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 3h6a2 2 0 0 1 2 2v16"/>
                    <path d="M20 3h-6a2 2 0 0 0-2 2"/>
                    <path d="M4 3v16h6l2 2 2-2h6V3"/>
                </svg>

            </div>

            <span class="academic-number">
                {{ $tasksCount }}
            </span>

        </div>

        <h3>Tareas</h3>

        <p>
            Crea tareas, establece fechas de entrega
            y consulta el cumplimiento de tus estudiantes.
        </p>

        <a class="academic-link"
   href="{{ route('teacher.tasks.index') }}">

    Gestionar tareas
    <span>→</span>

</a>

    </div>

    {{-- EVALUACIONES --}}

    <div class="academic-card">

        <div class="academic-card-top">

            <div class="academic-icon">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="5" y="4" width="14" height="17" rx="2"/>
                    <rect x="9" y="2" width="6" height="4" rx="1"/>
                    <path d="M9 11h6M9 15h6"/>
                </svg>

            </div>

            <span class="academic-number">
                {{ $assessmentsCount }}
            </span>

        </div>

        <h3>Evaluaciones</h3>

        <p>
            Registra actividades evaluadas y define
            la puntuación máxima de cada evaluación.
        </p>

        <a class="academic-link"
   href="{{ route('teacher.assessments.index') }}">
    Gestionar evaluaciones
    <span>→</span>
</a>

    </div>

    {{-- CALIFICACIONES --}}

    <div class="academic-card">

        <div class="academic-card-top">

            <div class="academic-icon">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M22 10L12 4 2 10l10 6 10-6z"/>
                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    <path d="M22 10v6"/>
                </svg>

            </div>

            <span class="academic-number">
                {{ $gradesCount }}
            </span>

        </div>

        <h3>Calificaciones</h3>

        <p>
            Registra, actualiza y publica las notas
            correspondientes a cada estudiante.
        </p>

        <a class="academic-link"
   href="{{ route('teacher.grades.index') }}">
    Gestionar calificaciones
    <span>→</span>
</a>

    </div>

</div>

<div class="box">

    <h3>Mis asignaciones académicas</h3>

    <p class="mut">
        Grupos y materias que tienes asignados
        durante el período académico vigente.
    </p>

    @if ($groups->isEmpty())

        <p class="mut" style="padding:18px">
            No tienes asignaciones académicas actualmente.
        </p>

    @else

        <div class="academic-groups">

            @foreach ($groups as $group)

                <div class="academic-group">

                    <div class="academic-icon">

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="13" rx="2"/>
                            <path d="M12 16v5M8 21h8"/>
                            <path d="M7 12l4-4 3 3 3-4"/>
                        </svg>

                    </div>

                    <div>

                        <h4>{{ $group->subjects }}</h4>

                        <p>{{ $group->name }}</p>

                    </div>

                </div>

            @endforeach

        </div>

    @endif

</div>

@endsection