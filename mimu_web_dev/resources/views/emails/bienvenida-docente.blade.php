@extends('emails.base')

@section('titulo', 'Bienvenido al portal docente MIMU')

@section('contenido')

<h1 style="font-size:26px;text-align:center;color:#0D1934;margin:0 0 24px;">
    ¡Bienvenido al equipo docente de MIMU!
</h1>

<p>Hola, <strong>{{ $nombre }}</strong>:</p>

<p>
    Tu institución educativa ha habilitado tu cuenta de docente
    en la plataforma MIMU.
</p>

<p>
    Desde el portal docente podrás gestionar la información académica,
    registrar asistencia y seguimiento diario, publicar tareas,
    calificaciones y mantener una comunicación con las familias.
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
    Primer inicio de sesión
</h2>

<ol style="padding-left:22px;">
    <li>Accede al portal web de MIMU.</li>
    <li>Ingresa las credenciales proporcionadas.</li>
    <li>Establece una nueva contraseña.</li>
    <li>Lee y acepta los términos y condiciones.</li>
    <li>Consulta los grupos y asignaturas que tienes asignados.</li>
</ol>

@if(!empty($urlPortal))

<div style="text-align:center;margin:28px 0;">

    <a href="{{ $urlPortal }}"
       style="display:inline-block;background-color:#0D1934;color:#FFFFFF;text-decoration:none;padding:15px 28px;border-radius:12px;font-weight:bold;">
        Acceder al portal docente
    </a>

</div>

@endif

<div style="background-color:#FFF0E8;border-left:4px solid #E75B4C;border-radius:8px;padding:16px;margin:25px 0;">

    <strong style="color:#A54D39;">
        Recomendación de seguridad
    </strong>

    <p style="font-size:13px;color:#A54D39;margin:8px 0 0;">
        Cambia tu contraseña temporal durante el primer acceso
        y protege la información de tus estudiantes.
    </p>

</div>

<p style="text-align:center;font-size:17px;font-weight:bold;color:#248D70;">
    ¡Juntos fortalecemos la educación!
</p>

@endsection