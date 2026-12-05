@extends('layouts.app')

@section('title', 'Restablecer contraseña · MIMU')

@section('content')

<div class="login">

    <form class="lf" id="formRestablecer">

        <div class="lg">

            <img src="{{ asset('assets/logo.png') }}"
                 alt="mimu"
                 width="150">

        </div>

        <h2 id="titulo"
            style="text-align:center; color:#0D1934;">

            Restablecer contraseña

        </h2>

        <p id="descripcion"
           style="text-align:center; color:#DCE5F0;
                  font-size:14px; line-height:1.6;">

            Crea una nueva contraseña segura
            para acceder a MIMU Web.

        </p>

        <div id="campos">

            <input type="password"
                   id="password"
                   placeholder="Nueva contraseña"
                   aria-label="Nueva contraseña"
                   autocomplete="new-password"
                   minlength="8"
                   maxlength="128"
                   style="width:100%; margin-bottom:12px;"
                   required>

            <input type="password"
                   id="confirmacion"
                   placeholder="Confirmar contraseña"
                   aria-label="Confirmar contraseña"
                   autocomplete="new-password"
                   maxlength="128"
                   style="width:100%; margin-bottom:12px;"
                   required>

            <label style="display:flex; align-items:center;
                          gap:8px; font-size:13px;
                          margin-bottom:15px;">

                <input type="checkbox"
                       id="mostrarPassword"
                       style="width:auto;">

                Mostrar contraseñas

            </label>

            <div style="background:#F0F9F5;
                        border-radius:12px;
                        padding:15px;
                        font-size:13px;
                        line-height:1.8;
                        color:#FFFFFF;">

                <strong>
                    Tu contraseña debe contener:
                </strong>

                <ul style="padding-left:18px;
                           margin-bottom:0;">

                    <li>Mínimo 8 caracteres.</li>

                    <li>Una letra mayúscula.</li>

                    <li>Una letra minúscula.</li>

                    <li>Un número.</li>

                    <li>Un carácter especial.</li>

                </ul>

            </div>

        </div>

        <p id="mensaje"
           role="status"
           aria-live="polite"
           style="display:none; padding:12px;
                  border-radius:10px;
                  font-size:14px;
                  line-height:1.6;">
        </p>

        <button class="btn"
                type="submit"
                id="btnGuardar">

            Guardar nueva contraseña

        </button>

        <button type="button"
                class="fg"
                onclick="window.location.href='{{ route('login') }}'">

            Volver al inicio de sesión

        </button>

    </form>

</div>

<script>

    const formulario =
        document.getElementById('formRestablecer');

    const password =
        document.getElementById('password');

    const confirmacion =
        document.getElementById('confirmacion');

    const mensaje =
        document.getElementById('mensaje');

    const btnGuardar =
        document.getElementById('btnGuardar');

    const campos =
        document.getElementById('campos');

    const parametros =
        new URLSearchParams(window.location.search);

    let token = parametros.get('token') || '';

    // Retirar el token de la barra de direcciones.

    window.history.replaceState(
        null,
        '',
        window.location.pathname
    );

    function mostrarMensaje(texto, exito) {

        mensaje.textContent = texto;

        mensaje.style.display = 'block';

        mensaje.style.background = exito
            ? '#DDF3EB'
            : '#FFF0E8';

        mensaje.style.color = exito
            ? '#248D70'
            : '#A54D39';
    }

    document.getElementById('mostrarPassword')
        .addEventListener('change', function() {

            const tipo = this.checked
                ? 'text'
                : 'password';

            password.type = tipo;

            confirmacion.type = tipo;
        });

    // Comprobar el formato del token.

    if (!/^[a-f0-9]{64}$/.test(token)) {

        campos.style.display = 'none';

        btnGuardar.style.display = 'none';

        mostrarMensaje(

            'El enlace de recuperación no es válido. '
            + 'Solicita uno nuevo desde el inicio de sesión.',

            false
        );
    }

    formulario.addEventListener(
        'submit',
        async function(evento) {

            evento.preventDefault();

            if (!/^[a-f0-9]{64}$/.test(token)) {
                return;
            }

            const nueva = password.value;

            const confirmar = confirmacion.value;

            if (

                nueva.length < 8 ||

                nueva.length > 128 ||

                !/[A-Z]/.test(nueva) ||

                !/[a-z]/.test(nueva) ||

                !/[0-9]/.test(nueva) ||

                !/[^a-zA-Z0-9\s]/.test(nueva)

            ) {

                mostrarMensaje(

                    'La contraseña no cumple '
                    + 'los requisitos de seguridad.',

                    false
                );

                return;
            }

            if (nueva !== confirmar) {

                mostrarMensaje(

                    'Las contraseñas no coinciden.',

                    false
                );

                return;
            }

            btnGuardar.disabled = true;

            btnGuardar.textContent = 'Guardando...';

            mensaje.style.display = 'none';

            try {

                const respuesta = await fetch(
                    @json(url('/api/reset-password')),
                    {

                        method: 'POST',

                        headers: {

                            'Content-Type': 'application/json',

                            'Accept': 'application/json'
                        },

                        body: JSON.stringify({

                            token: token,

                            password: nueva,

                            password_confirmation: confirmar
                        })
                    }
                );

                const datos = await respuesta.json();

                if (!respuesta.ok) {

                    let error = datos.message ||
                        'No se pudo actualizar la contraseña.';

                    if (datos.errors) {

                        const errores =
                            Object.values(datos.errors).flat();

                        if (errores.length > 0) {
                            error = errores[0];
                        }
                    }

                    mostrarMensaje(error, false);

                    return;
                }

                formulario.reset();

                token = '';

                campos.style.display = 'none';

                btnGuardar.style.display = 'none';

                document.getElementById('titulo')
                    .textContent =
                        '¡Contraseña actualizada!';

                document.getElementById('descripcion')
                    .textContent =
                        'Ya puedes acceder nuevamente a MIMU.';

                mostrarMensaje(

                    'Tu contraseña fue restablecida '
                    + 'correctamente. Inicia sesión '
                    + 'con tu nueva contraseña.',

                    true
                );

            } catch (error) {

                mostrarMensaje(

                    'No se pudo conectar con el servidor. '
                    + 'Intenta nuevamente.',

                    false
                );

            } finally {

                btnGuardar.disabled = false;

                btnGuardar.textContent =
                    'Guardar nueva contraseña';
            }
        }
    );

</script>

@endsection