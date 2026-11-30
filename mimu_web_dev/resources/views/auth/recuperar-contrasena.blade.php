@extends('layouts.app')

@section('title', 'Recuperar contraseña · MIMU')

@section('content')

<div class="login">

    <form class="lf" id="formRecuperar">

        <div class="lg">

            <img src="{{ asset('assets/logo.png') }}"
                 alt="mimu"
                 width="150">

        </div>

        <h2 style="text-align:center; color:#FFFFFF;">
    ¿Olvidaste tu contraseña?
</h2>

<p style="text-align:center; color:#DCE5F0;
          font-size:14px; line-height:1.6;">

    Ingresa el correo electrónico asociado
    a tu cuenta de MIMU Web.

    Te enviaremos un enlace para restablecer
    tu contraseña.

</p>

        <input type="email"
               id="correo"
               name="email"
               placeholder="Correo electrónico"
               aria-label="Correo electrónico"
               autocomplete="email"
               maxlength="255"
               required>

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
                id="btnEnviar">

            Enviar enlace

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
        document.getElementById('formRecuperar');

    const correo =
        document.getElementById('correo');

    const mensaje =
        document.getElementById('mensaje');

    const btnEnviar =
        document.getElementById('btnEnviar');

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

    formulario.addEventListener(
        'submit',
        async function(evento) {

            evento.preventDefault();

            btnEnviar.disabled = true;

            btnEnviar.textContent = 'Enviando...';

            mensaje.style.display = 'none';

            try {

                const respuesta = await fetch(
                    @json(url('/api/forgot-password')),
                    {
                        method: 'POST',

                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },

                        body: JSON.stringify({

                            email: correo.value.trim()

                        })
                    }
                );

                const datos = await respuesta.json();

                if (!respuesta.ok) {

                    let error = datos.message ||
                        'No se pudo procesar la solicitud.';

                    if (datos.errors) {

                        const errores =
                            Object.values(datos.errors).flat();

                        if (errores.length > 0) {
                            error = errores[0];
                        }
                    }

                    if (respuesta.status === 429) {

                        error = 'Demasiadas solicitudes. '
                            + 'Intenta nuevamente más tarde.';
                    }

                    mostrarMensaje(error, false);

                    return;
                }

                mostrarMensaje(

                    'Si el correo está registrado, recibirás '
                    + 'un enlace para recuperar tu contraseña. '
                    + 'Revisa también la carpeta de spam.',

                    true
                );

                correo.readOnly = true;

                btnEnviar.style.display = 'none';

            } catch (error) {

                mostrarMensaje(

                    'No se pudo conectar con el servidor. '
                    + 'Intenta nuevamente.',

                    false
                );

            } finally {

                btnEnviar.disabled = false;

                btnEnviar.textContent = 'Enviar enlace';
            }
        }
    );

</script>

@endsection