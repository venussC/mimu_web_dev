<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Recupera tu contraseña | MIMU</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #EAF8F3;
            font-family: Arial, sans-serif;
            color: #0D1934;
        }

        .card {
            width: 100%;
            max-width: 420px;
            padding: 36px 28px;
            background: white;
            border-radius: 28px;
            text-align: center;
            box-shadow: 0 12px 40px #0D193415;
        }

        .logo {
            font-size: 42px;
            font-weight: 800;
            letter-spacing: 4px;
            color: #0D1934;
        }

        .slogan {
            color: #248D70;
            font-size: 14px;
        }

        .lock {
            font-size: 48px;
            margin: 28px 0 15px;
        }

        h1 {
            font-size: 25px;
        }

        p {
            font-size: 15px;
            line-height: 1.7;
            color: #526079;
        }

        .button {
            display: block;
            margin: 28px 0 20px;
            padding: 17px;
            border-radius: 14px;
            background: #0D1934;
            color: white;
            font-weight: bold;
            text-decoration: none;
        }

        .note {
            padding: 14px;
            background: #EAF8F3;
            border-radius: 12px;
            font-size: 13px;
            color: #248D70;
        }
    </style>
</head>

<body>

    <main class="card">

        <div class="logo">MIMU</div>

        <div class="slogan">
            La escuela en tu bolsillo
        </div>

        <div class="lock">&#128274;</div>

        <h1>Recupera tu contraseña</h1>

        <p>
            Abre la aplicación MIMU para crear
            una nueva contraseña segura.
        </p>

        <a class="button" href="{{ $deepLink }}">
            Abrir MIMU
        </a>

        <div class="note">
            Debes tener instalada la aplicación MIMU.
            El enlace de recuperación tiene una
            validez de 60 minutos.
        </div>

        <p style="font-size:12px;margin-top:24px;">
            Si no solicitaste este cambio,
            puedes cerrar esta página.
        </p>

    </main>

</body>
</html>