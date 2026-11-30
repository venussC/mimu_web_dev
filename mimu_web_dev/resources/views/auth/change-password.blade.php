@extends('layouts.app')

@section('title', 'Nueva contraseña · MIMU')

@section('content')

<style>

    .activation-card {
        width: 100%;
        max-width: 440px;
        box-sizing: border-box;
    }

    .activation-icon {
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

    .activation-icon svg {
        width: 30px;
        height: 30px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.7;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .activation-title {
        color: #15243f;
        font-family: 'Fredoka', sans-serif;
        font-weight: 500;
        font-size: 1.65rem;
        text-align: center;
        margin-bottom: 10px;
    }

    .activation-description {
        color: #777;
        font-size: .87rem;
        line-height: 1.6;
        text-align: center;
        margin-bottom: 24px;
    }

    .activation-card label {
        display: block;
        text-align: left;
        font-weight: 600;
        font-size: .82rem;
        color: #15243f;
        margin: 12px 0 6px;
    }

    .activation-card input {
        width: 100%;
        box-sizing: border-box;
    }

    .password-rules {
        background: #fdf9f5;
        border-left: 3px solid #ff9a70;
        border-radius: 8px;
        padding: 12px;
        text-align: left;
        font-size: .76rem;
        line-height: 1.7;
        color: #777;
        margin: 16px 0;
    }

    .activation-error {
        background: #fff0ed;
        color: #a94442;
        padding: 10px;
        border-radius: 8px;
        font-size: .8rem;
        margin: 12px 0;
    }

    .activation-logout {
        margin-top: 18px;
        text-align: center;
    }

    .activation-logout button {
        background: none;
        border: none;
        color: #a65330;
        font: inherit;
        font-size: .83rem;
        cursor: pointer;
    }

</style>

<div class="login">

    <div class="lf activation-card">

        <form method="POST"
              action="{{ route('activation.password.store') }}">

            @csrf

            <div class="lg">

                <img src="{{ asset('assets/logo.png') }}"
                     alt="MIMU"
                     width="150">

            </div>

            <div class="activation-icon">

                <svg viewBox="0 0 24 24">

                    <rect x="4"
                          y="11"
                          width="16"
                          height="11"
                          rx="2"/>

                    <path d="M8 11V7a4 4 0 0 1 8 0v4"/>

                    <path d="M12 15v3"/>

                </svg>

            </div>

            <h1 class="activation-title">
                Crea tu nueva contraseña
            </h1>

            <p class="activation-description">

                Hola, {{ $user->name }}.

                Por seguridad, debes crear una nueva
                contraseña para continuar.

            </p>

            <label for="current_password">
                Contraseña temporal
            </label>

            <input id="current_password"
                   type="password"
                   name="current_password"
                   placeholder="Ingresa tu contraseña temporal"
                   autocomplete="current-password"
                   maxlength="255"
                   required>

            <label for="password">
                Nueva contraseña
            </label>

            <input id="password"
                   type="password"
                   name="password"
                   placeholder="Ingresa tu nueva contraseña"
                   autocomplete="new-password"
                   minlength="8"
                   maxlength="128"
                   required>

            <label for="password_confirmation">
                Confirmar contraseña
            </label>

            <input id="password_confirmation"
                   type="password"
                   name="password_confirmation"
                   placeholder="Repite tu nueva contraseña"
                   autocomplete="new-password"
                   minlength="8"
                   maxlength="128"
                   required>

            <div class="password-rules">

                <strong>Tu contraseña debe contener:</strong>

                <br>• Mínimo 8 caracteres.
                <br>• Una letra mayúscula y una minúscula.
                <br>• Al menos un número.
                <br>• Al menos un símbolo especial.

            </div>

            @if ($errors->any())

                <div class="activation-error" role="alert">
                    {{ $errors->first() }}
                </div>

            @endif

            <button class="btn" type="submit">
                Guardar contraseña
            </button>

        </form>

        <form class="activation-logout"
              method="POST"
              action="{{ route('logout') }}">

            @csrf

            <button type="submit">
                Cerrar sesión
            </button>

        </form>

    </div>

</div>

@endsection