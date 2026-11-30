@extends('layouts.app')

@section('title', 'Términos y condiciones · MIMU')

@section('content')

<style>

    .terms-card {
        width: 100%;
        max-width: 540px;
        box-sizing: border-box;
    }

    .terms-icon {
        width: 64px;
        height: 64px;
        margin: 8px auto 18px;
        border-radius: 50%;
        background: #fff0e7;
        color: #d7835d;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .terms-icon svg {
        width: 30px;
        height: 30px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.7;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .terms-title {
        color: #15243f;
        font-family: 'Fredoka', sans-serif;
        font-size: 1.7rem;
        font-weight: 500;
        text-align: center;
        margin-bottom: 10px;
    }

    .terms-description {
        color: #777;
        text-align: center;
        font-size: .86rem;
        line-height: 1.6;
        margin-bottom: 20px;
    }

    .terms-content {
        background: #fdf9f5;
        border: 1px solid #eae7e2;
        border-radius: 12px;
        padding: 18px;
        max-height: 280px;
        overflow-y: auto;
        text-align: left;
        margin: 18px 0;
    }

    .terms-content h3 {
        color: #15243f;
        font-size: 1rem;
        margin-bottom: 6px;
    }

    .terms-version {
        color: #a65330;
        font-size: .75rem;
        margin-bottom: 14px;
    }

    .terms-text {
        color: #645a55;
        font-size: .84rem;
        line-height: 1.8;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .terms-acceptance {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        text-align: left;
        font-size: .85rem;
        line-height: 1.5;
        color: #15243f;
        margin: 18px 0;
        cursor: pointer;
    }

    .terms-acceptance input {
        width: 18px;
        height: 18px;
        flex-shrink: 0;
        margin-top: 2px;
        accent-color: #e88d67;
    }

    .terms-success {
        background: #e3f3e8;
        color: #32734c;
        padding: 12px;
        border-radius: 8px;
        font-size: .8rem;
        margin: 12px 0;
    }

    .terms-error {
        background: #fff0ed;
        color: #a94442;
        padding: 12px;
        border-radius: 8px;
        font-size: .8rem;
        margin: 12px 0;
    }

    .terms-logout {
        text-align: center;
        margin-top: 18px;
    }

    .terms-logout button {
        border: none;
        background: none;
        color: #a65330;
        font: inherit;
        font-size: .83rem;
        cursor: pointer;
    }

    .terms-card .btn:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

</style>

<div class="login">

    <div class="lf terms-card">

        <form method="POST"
              action="{{ route('activation.terms.store') }}">

            @csrf

            <input type="hidden"
                   name="terms_id"
                   value="{{ $terms->id }}">

            <div class="lg">

                <img src="{{ asset('assets/logo.png') }}"
                     alt="MIMU"
                     width="150">

            </div>

            <div class="terms-icon">

                <svg viewBox="0 0 24 24">

                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>

                    <path d="M14 2v6h6"/>

                    <path d="m8 15 3 3 5-6"/>

                </svg>

            </div>

            <h1 class="terms-title">
                Términos y condiciones
            </h1>

            <p class="terms-description">

                Antes de continuar, revisa las
                condiciones de uso de MIMU.

            </p>

            @if (session('status'))

                <div class="terms-success" role="status">
                    {{ session('status') }}
                </div>

            @endif

            <div class="terms-content"
                 tabindex="0"
                 aria-label="Contenido de términos y condiciones">

                <h3>{{ $terms->title }}</h3>

                <p class="terms-version">
                    Versión: {{ $terms->version }}
                </p>

                <div class="terms-text">{{ $terms->content }}</div>

            </div>

            <label class="terms-acceptance">

                <input type="checkbox"
                       id="accepted"
                       name="accepted"
                       value="1"
                       @checked(old('accepted'))
                       required>

                <span>
                    He leído y acepto los términos
                    y condiciones de MIMU.
                </span>

            </label>

            @if ($errors->any())

                <div class="terms-error" role="alert">
                    {{ $errors->first() }}
                </div>

            @endif

            <button class="btn"
                    id="acceptButton"
                    type="submit">

                Aceptar y continuar

            </button>

        </form>

        <form class="terms-logout"
              method="POST"
              action="{{ route('logout') }}">

            @csrf

            <button type="submit">
                Cerrar sesión
            </button>

        </form>

    </div>

</div>

<script>

    const accepted = document.getElementById('accepted');

    const acceptButton = document.getElementById(
        'acceptButton'
    );

    function updateButton() {

        acceptButton.disabled = !accepted.checked;

    }

    accepted.addEventListener('change', updateButton);

    updateButton();

</script>

@endsection