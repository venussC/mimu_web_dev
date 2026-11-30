@extends('layouts.admin')

@section('title', 'Administración · MIMU')

@section('page')

<style>

    .admin-dashboard-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
        margin-bottom: 26px;
    }

    .admin-stat {
        display: flex;
        flex-direction: column;
        gap: 18px;
        padding: 22px;
        background: #fff;
        border: 1px solid #eae7e2;
        border-radius: 18px;
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .admin-stat:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 24px rgba(21, 36, 63, .08);
    }

    .admin-stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .admin-stat-icon {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #ffeadc;
        color: #b85d38;
        border-radius: 14px;
    }

    .admin-stat-icon svg {
        width: 25px;
        height: 25px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .admin-stat-number {
        font-size: 2.2rem;
        font-weight: 800;
        color: #15243f;
    }

    .admin-stat h3 {
        color: #15243f;
        margin: 0;
        font-size: 1rem;
    }

    .admin-stat-link {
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

    .admin-stat-link:hover {
        background: #ffdbca;
    }

    .admin-stat-link:focus-visible {
        outline: 2px solid #15243f;
        outline-offset: 3px;
    }

    .admin-stat-link span:last-child {
        font-size: 1.2rem;
    }

    .admin-account-actions {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 20px;
    }

    @media (max-width: 1100px) {
        .admin-dashboard-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 550px) {
        .admin-dashboard-grid {
            grid-template-columns: 1fr;
        }
    }

</style>

<div class="ttl">

    <h1>¡Bienvenid@, {{ $adminName ?? 'Administrador' }}!</h1>

    <p>Panel de administración de MIMU</p>

</div>

<div class="admin-dashboard-grid">

    {{-- ESTUDIANTES --}}

    <div class="admin-stat">

        <div class="admin-stat-top">

            <div class="admin-stat-icon">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M22 10L12 4 2 10l10 6 10-6z"/>
                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    <path d="M22 10v6"/>
                </svg>

            </div>

            <span class="admin-stat-number">
                {{ $studentsCount }}
            </span>

        </div>

        <h3>Estudiantes</h3>

        <a class="admin-stat-link"
           href="{{ route('admin.students.index') }}">

            <span>Gestionar estudiantes</span>
            <span aria-hidden="true">→</span>

        </a>

    </div>

    {{-- DOCENTES --}}

    <div class="admin-stat">

        <div class="admin-stat-top">

            <div class="admin-stat-icon">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="3" width="18" height="13" rx="2"/>
                    <path d="M12 16v5M8 21h8"/>
                    <path d="M7 12l4-4 3 3 3-4"/>
                </svg>

            </div>

            <span class="admin-stat-number">
                {{ $teachersCount }}
            </span>

        </div>

        <h3>Docentes</h3>

        <a class="admin-stat-link"
           href="{{ route('admin.teachers.index') }}">

            <span>Gestionar docentes</span>
            <span aria-hidden="true">→</span>

        </a>

    </div>

    {{-- PADRES Y TUTORES --}}

    <div class="admin-stat">

        <div class="admin-stat-top">

            <div class="admin-stat-icon">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="9" cy="7" r="3"/>
                    <path d="M3 21v-3a6 6 0 0 1 12 0v3"/>
                    <path d="M16 4a3 3 0 0 1 0 6"/>
                    <path d="M18 14a5 5 0 0 1 3 5v2"/>
                </svg>

            </div>

            <span class="admin-stat-number">
                {{ $guardiansCount }}
            </span>

        </div>

        <h3>Padres/tutores</h3>

        <a class="admin-stat-link"
           href="{{ route('admin.guardians.index') }}">

            <span>Gestionar tutores</span>
            <span aria-hidden="true">→</span>

        </a>

    </div>

    {{-- VINCULACIONES --}}

    <div class="admin-stat">

        <div class="admin-stat-top">

            <div class="admin-stat-icon">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M10 13a5 5 0 0 0 7 0l4-4a5 5 0 0 0-7-7l-2 2"/>
                    <path d="M14 11a5 5 0 0 0-7 0l-4 4a5 5 0 0 0 7 7l2-2"/>
                </svg>

            </div>

            <span class="admin-stat-number">
                {{ $pendingLinksCount }}
            </span>

        </div>

        <h3>Vinculaciones pendientes</h3>

        <a class="admin-stat-link"
           href="{{ route('admin.links.index') }}">

            <span>Gestionar vinculaciones</span>
            <span aria-hidden="true">→</span>

        </a>

    </div>

</div>

<div class="box">

    <h3>Gestión de cuentas</h3>

    <p class="mut">
        Registra docentes y padres/tutores para
        proporcionarles acceso a MIMU.
    </p>

    <div class="admin-account-actions">

        <a class="btn"
           href="{{ route('admin.guardians.index') }}">

            + Crear cuenta de tutor

        </a>

        <a class="btn"
           href="{{ route('admin.teachers.index') }}">

            + Crear cuenta de docente

        </a>

    </div>

</div>

@endsection