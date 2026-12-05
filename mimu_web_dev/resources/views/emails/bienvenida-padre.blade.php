@extends('emails.base')

@section('titulo', 'Bienvenido a MIMU')

@section('contenido')

<h1 style="font-size:26px;text-align:center;color:#0D1934;margin:0 0 24px;">
    ¡Te damos la bienvenida a MIMU!
</h1>

<p>Hola, <strong>{{ $nombre }}</strong>:</p>

<p>
    Tu institución educativa ha creado una cuenta para ti en MIMU,
    una plataforma diseñada para acercar a las familias a la educación
    de sus hijos.
</p>

<p>
    Desde nuestra aplicación podrás consultar tareas, calificaciones,
    asistencia, seguimiento diario, avisos, eventos y mensajes escolares.
</p>

<div style="background-color:#F0F9F5;border:1px solid #B9E9DA;border-radius:14px;padding:22px;margin:25px 0;">

    <h2 style="font-size:18px;margin:0 0 18px;color:#0D1934;">
        Tus credenciales de acceso
    </h2>

    <p style="font-size:12px;color:#64748B;margin:0;">
        Correo electrónico
    </p>

    <p style="font-size:15px;font-weight:bold;margin:4px 0 18px;word-break:break-all;">
        {{ $correo }}
    </p>

    <p style="font-size:12px;color:#64748B;margin:0;">
        Contraseña temporal
    </p>

    <p style="font-size:19px;font-weight:bold;letter-spacing:1px;margin:4px 0;word-break:break-all;">
        {{ $contrasenaTemporal }}
    </p>

</div>

<h2 style="font-size:18px;color:#0D1934;">
    ¿Cómo comenzar?
</h2>

<ol style="padding-left:22px;">
    <li>Abre la aplicación móvil MIMU.</li>
    <li>Ingresa tu correo y contraseña temporal.</li>
    <li>Crea una nueva contraseña segura.</li>
    <li>Lee y acepta los términos y condiciones.</li>
    <li>Consulta la información de tus hijos vinculados.</li>
</ol>

<div style="background-color:#FFF0E8;border-left:4px solid #E75B4C;border-radius:8px;padding:16px;margin:25px 0;">

    <strong style="color:#A54D39;">
        Tu seguridad es importante
    </strong>

    <p style="font-size:13px;color:#A54D39;margin:8px 0 0;">
        La contraseña es temporal y deberá cambiarse durante
        el primer inicio de sesión. No compartas tus credenciales.
    </p>

</div>

<p style="text-align:center;font-size:17px;font-weight:bold;color:#248D70;">
    ¡Crezcamos juntos!
</p>

<p style="text-align:center;">
    Gracias por formar parte de nuestra comunidad educativa.
</p>

@endsection