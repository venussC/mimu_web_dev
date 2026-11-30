@extends('emails.base')

@section('titulo', 'Restablece tu contraseña de MIMU')

@section('contenido')

<h1 style="font-size:26px;text-align:center;color:#0D1934;margin:0 0 24px;">
    Recupera tu contraseña
</h1>

<p>Hola, <strong>{{ $nombre }}</strong>:</p>

<p>
    Hemos recibido una solicitud para restablecer la contraseña
    de tu cuenta de MIMU.
</p>

<p>
    Para crear una nueva contraseña, presiona el siguiente botón:
</p>

<div style="text-align:center;margin:32px 0;">

    <a href="{{ $urlRecuperacion }}"
       style="display:inline-block;background-color:#0D1934;color:#FFFFFF;text-decoration:none;padding:16px 28px;border-radius:12px;font-weight:bold;">
        Restablecer contraseña
    </a>

</div>

<div style="background-color:#F0F9F5;border:1px solid #B9E9DA;border-radius:12px;padding:18px;margin:25px 0;">

    <strong style="color:#248D70;">
        Validez del enlace
    </strong>

    <p style="font-size:13px;margin:8px 0 0;">
        Este enlace estará disponible durante 60 minutos
        y solamente podrá utilizarse una vez.
    </p>

</div>

<p style="font-size:13px;">
    Si el botón no funciona, copia y pega el siguiente enlace
    en tu navegador:
</p>

<p style="font-size:12px;word-break:break-all;color:#248D70;">
    <a href="{{ $urlRecuperacion }}" style="color:#248D70;">
        {{ $urlRecuperacion }}
    </a>
</p>

<div style="background-color:#FFF0E8;border-left:4px solid #E75B4C;border-radius:8px;padding:16px;margin:25px 0;">

    <strong style="color:#A54D39;">
        ¿No solicitaste este cambio?
    </strong>

    <p style="font-size:13px;color:#A54D39;margin:8px 0 0;">
        Puedes ignorar este mensaje. Tu contraseña actual
        permanecerá sin cambios.
    </p>

</div>

<p style="text-align:center;">
    Gracias por confiar en MIMU.
</p>

@endsection