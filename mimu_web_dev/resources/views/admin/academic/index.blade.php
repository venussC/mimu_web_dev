@extends('layouts.admin')

@section('title', 'Académico · MIMU')

@section('page')

<style>

    .supervision-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 20px;
        margin-top: 25px;
    }

    .supervision-card {
        background: #FFFFFF;
        border: 1px solid #EAE7E2;
        border-radius: 18px;
        padding: 24px;
        display: flex;
        flex-direction: column;
        gap: 18px;
        transition: .2s;
    }

    .supervision-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 24px rgba(21,36,63,.08);
    }

    .supervision-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .supervision-icon {
        width: 50px;
        height: 50px;
        border-radius: 14px;
        background: #FFEADC;
        color: #B85D38;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .supervision-icon svg {
        width: 26px;
        height: 26px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.7;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .supervision-number {
        font-size: 34px;
        font-weight: 800;
        color: #15243F;
    }

    .supervision-card h3 {
        color: #15243F;
        margin: 0;
    }

    .supervision-card p {
        color: #687386;
        font-size: 14px;
        line-height: 1.6;
        margin: 0;
    }

    .supervision-link {
        background: #FFF0E7;
        color: #A65330 !important;
        padding: 13px 15px;
        border-radius: 10px;
        text-decoration: none !important;
        display: flex;
        justify-content: space-between;
        font-size: 14px;
        font-weight: 700;
        margin-top: auto;
    }

    .supervision-link:hover {
        background: #FFDBCA;
    }

    .supervision-info {
        background: #FFFFFF;
        border: 1px solid #EAE7E2;
        border-radius: 18px;
        padding: 24px;
        margin-top: 24px;
    }

    .supervision-info h3 {
        color: #15243F;
    }

    .supervision-info p {
        color: #687386;
        line-height: 1.7;
    }

    @media (max-width: 950px) {
        .supervision-grid {
            grid-template-columns: 1fr;
        }
    }

</style>

<div class="ttl">

    <h1>Supervisión académica</h1>

    <p>
        Consulta las actividades académicas registradas
        por los docentes de la institución.
    </p>

</div>

<div class="supervision-grid">

    {{-- TAREAS --}}

    <article class="supervision-card">

        <div class="supervision-top">

            <div class="supervision-icon">

                <svg viewBox="0 0 24 24">
                    <path d="M12 7v14"/>
                    <path d="M3 4h5a4 4 0 0 1 4 4
                             4 4 0 0 1 4-4h5v15h-5
                             a4 4 0 0 0-4 2
                             4 4 0 0 0-4-2H3z"/>
                </svg>

            </div>

            <span class="supervision-number">
                {{ $tasksCount }}
            </span>

        </div>

        <h3>Tareas</h3>

        <p>
            Consulta las tareas creadas por los docentes,
            sus fechas de entrega y estados de publicación.
        </p>

        <a class="supervision-link"
           href="{{ route('admin.academic.tasks') }}">

            <span>Consultar tareas</span>
            <span>&rarr;</span>

        </a>

    </article>


    {{-- EVALUACIONES --}}

    <article class="supervision-card">

        <div class="supervision-top">

            <div class="supervision-icon">

                <svg viewBox="0 0 24 24">
                    <rect x="5" y="4" width="14"
                          height="17" rx="2"/>
                    <rect x="9" y="2" width="6"
                          height="4" rx="1"/>
                    <path d="M9 11h6M9 15h6"/>
                </svg>

            </div>

            <span class="supervision-number">
                {{ $assessmentsCount }}
            </span>

        </div>

        <h3>Evaluaciones</h3>

        <p>
            Supervisa las actividades evaluadas,
            materias y puntuaciones máximas.
        </p>

        <a class="supervision-link"
           href="{{ route('admin.academic.assessments') }}">

            <span>Consultar evaluaciones</span>
            <span>&rarr;</span>

        </a>

    </article>


    {{-- CALIFICACIONES --}}

    <article class="supervision-card">

        <div class="supervision-top">

            <div class="supervision-icon">

                <svg viewBox="0 0 24 24">
                    <path d="M2 10l10-6 10 6-10 6z"/>
                    <path d="M6 13v5c4 3 8 3 12 0v-5"/>
                    <path d="M22 10v6"/>
                </svg>

            </div>

            <span class="supervision-number">
                {{ $gradesCount }}
            </span>

        </div>

        <h3>Calificaciones</h3>

        <p>
            Consulta las notas, observaciones y estados
            de publicación de los estudiantes.
        </p>

        <a class="supervision-link"
           href="{{ route('admin.academic.grades') }}">

            <span>Consultar calificaciones</span>
            <span>&rarr;</span>

        </a>

    </article>

</div>

<div class="supervision-info">

    <h3>Supervisión institucional</h3>

    <p>
        Desde este módulo puedes consultar la información
        académica de todos los grupos y docentes de la
        institución.
    </p>

    <p>
        Los registros académicos son administrados por
        los docentes responsables de cada asignación.
    </p>

</div>

@endsection