<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', 'MIMU')</title>
</head>

<body style="margin:0;padding:0;background-color:#F2F6F5;font-family:Arial,sans-serif;color:#0D1934;">

<table role="presentation" width="100%" cellspacing="0" cellpadding="0"
       style="background-color:#F2F6F5;">
    <tr>
        <td align="center" style="padding:30px 12px;">

            <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                   style="max-width:600px;background-color:#FFFFFF;border-radius:20px;overflow:hidden;">

                <tr>
                    <td align="center"
                        style="background-color:#B9E9DA;padding:35px 20px;">

                        <div style="font-size:52px;font-weight:bold;letter-spacing:-3px;color:#0D1934;">
                            mimu<span style="color:#E75B4C;">.</span>
                        </div>

                        <p style="font-size:14px;margin:8px 0 0;color:#0D1934;">
                            La escuela en tu bolsillo
                        </p>

                    </td>
                </tr>

                <tr>
                    <td style="padding:32px 28px;font-size:15px;line-height:1.7;">

                        @yield('contenido')

                    </td>
                </tr>

                <tr>
                    <td align="center"
                        style="background-color:#0D1934;padding:25px 20px;color:#FFFFFF;">

                        <p style="font-size:16px;font-weight:bold;margin:0 0 8px;">
                            Equipo MIMU
                        </p>

                        <p style="font-size:12px;margin:0 0 10px;">
                            La escuela en tu bolsillo
                        </p>

                        <a href="mailto:{{ config('mail.from.address') }}"
                           style="color:#B9E9DA;font-size:12px;text-decoration:none;">
                            {{ config('mail.from.address') }}
                        </a>

                        <p style="font-size:11px;color:#D1D5DB;margin:15px 0 0;">
                            © {{ date('Y') }} MIMU
                        </p>

                        <p style="font-size:11px;color:#D1D5DB;margin:5px 0 0;">
                            Este correo fue generado automáticamente.
                        </p>

                    </td>
                </tr>

            </table>

        </td>
    </tr>
</table>

</body>
</html>