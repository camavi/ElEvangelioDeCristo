<!doctype html>
<html lang="es" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $title }}</title>
    <style>
        :root { color-scheme: light only; supported-color-schemes: light; }
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0; mso-table-rspace: 0; }
        img { border: 0; outline: none; text-decoration: none; -ms-interpolation-mode: bicubic; }
        a[x-apple-data-detectors] { color: inherit !important; text-decoration: none !important; }
        @media only screen and (max-width: 620px) {
            .email-outer { padding: 18px 10px !important; }
            .email-padding { padding-left: 24px !important; padding-right: 24px !important; }
            .email-brand { font-size: 26px !important; }
            .email-title { font-size: 34px !important; }
            .email-button { display: block !important; text-align: center !important; }
        }
        @media (prefers-color-scheme: dark) {
            .email-canvas { background-color: #f0eade !important; }
            .email-paper { background-color: #faf8f3 !important; }
            .email-ink { color: #102436 !important; -webkit-text-fill-color: #102436 !important; }
            .email-muted { color: #536073 !important; -webkit-text-fill-color: #536073 !important; }
            .email-gold { color: #966314 !important; -webkit-text-fill-color: #966314 !important; }
            .email-button { background-color: #102436 !important; color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; }
        }
        [data-ogsc] .email-ink { color: #102436 !important; }
        [data-ogsc] .email-muted { color: #536073 !important; }
        [data-ogsc] .email-gold { color: #966314 !important; }
    </style>
</head>
<body class="email-canvas" bgcolor="#f0eade" style="margin:0;padding:0;background-color:#f0eade;background-image:linear-gradient(#f0eade,#f0eade);font-family:Inter,Arial,Helvetica,sans-serif;color:#102436;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">{{ $title }} {{ $body }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="email-outer" align="center" style="padding:36px 16px;">
    <!--[if mso]><table role="presentation" width="600" align="center"><tr><td><![endif]-->
    <table role="presentation" class="email-paper" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#faf8f3" style="max-width:600px;margin:0 auto;background-color:#faf8f3;background-image:linear-gradient(#faf8f3,#faf8f3);border:1px solid #e3d9c7;border-radius:8px;border-collapse:separate;overflow:hidden;">
        <tr><td class="email-padding email-paper" bgcolor="#faf8f3" style="padding:30px 38px 25px;background-image:linear-gradient(#faf8f3,#faf8f3);border-bottom:1px solid #e8dfd0;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td width="53" valign="middle"><img src="{{ rtrim(config('app.url'), '/') }}/images/logo.png" alt="EEDC" width="48" height="48" style="display:block;width:48px;height:48px;object-fit:contain;"></td>
                <td class="email-brand email-ink" valign="middle" style="padding-left:12px;font-family:'Libre Caslon Display',Georgia,'Times New Roman',serif;font-size:29px;font-weight:400;line-height:1.03;color:#102436;-webkit-text-fill-color:#102436;">El Evangelio<br>de Cristo</td>
            </tr></table>
        </td></tr>
        <tr><td height="4" bgcolor="#b58b43" style="height:4px;line-height:4px;font-size:0;background-image:linear-gradient(#b58b43,#b58b43);">&nbsp;</td></tr>
        <tr><td class="email-padding email-paper" bgcolor="#faf8f3" style="padding:35px 38px 30px;background-image:linear-gradient(#faf8f3,#faf8f3);">
            <p class="email-gold" style="margin:0 0 18px;font-size:10px;font-weight:600;letter-spacing:2px;color:#966314;-webkit-text-fill-color:#966314;">TU ESPACIO PERSONAL</p>
            <h1 class="email-title email-ink" style="margin:0 0 26px;font-family:'Libre Caslon Display',Georgia,'Times New Roman',serif;font-size:39px;line-height:1.15;font-weight:400;letter-spacing:-1px;color:#102436;-webkit-text-fill-color:#102436;">{{ $title }}</h1>
            <p class="email-ink" style="margin:0 0 15px;font-size:15px;line-height:1.85;color:#102436;-webkit-text-fill-color:#102436;">Hola, {{ $name }}.</p>
            <p class="email-muted" style="margin:0 0 27px;font-size:15px;line-height:1.85;color:#536073;-webkit-text-fill-color:#536073;">{{ $body }}</p>
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 26px;"><tr><td bgcolor="#102436" style="background-color:#102436;background-image:linear-gradient(#102436,#102436);border-radius:5px;mso-padding-alt:15px 24px;">
                <a class="email-button" href="{{ $actionUrl }}" style="display:inline-block;padding:15px 24px;border:1px solid #102436;border-radius:5px;background-color:#102436;background-image:linear-gradient(#102436,#102436);font-family:Inter,Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5;font-weight:500;text-decoration:none;color:#ffffff;-webkit-text-fill-color:#ffffff;">{{ $action }} &nbsp;→</a>
            </td></tr></table>
            <p class="email-muted" style="margin:0;font-size:12px;line-height:1.85;color:#536073;-webkit-text-fill-color:#536073;">Este enlace caduca en {{ $expires }} minutos. {{ $footer }}</p>
        </td></tr>
        <tr><td class="email-padding email-paper" bgcolor="#faf8f3" style="padding:0 38px 29px;background-image:linear-gradient(#faf8f3,#faf8f3);">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td style="border-top:1px solid #e8dfd0;padding-top:22px;">
                <p class="email-muted" style="margin:0 0 10px;font-size:11px;line-height:1.8;color:#536073;-webkit-text-fill-color:#536073;">Si el botón no funciona, copia y pega este enlace en tu navegador:</p>
                <p style="margin:0;font-size:10px;line-height:1.8;word-break:break-all;overflow-wrap:anywhere;"><a class="email-gold" href="{{ $actionUrl }}" style="color:#966314;-webkit-text-fill-color:#966314;text-decoration:underline;">{{ $actionUrl }}</a></p>
            </td></tr></table>
        </td></tr>
        <tr><td class="email-padding email-paper" bgcolor="#f3eddf" style="padding:24px 38px;background-color:#f3eddf;background-image:linear-gradient(#f3eddf,#f3eddf);border-top:1px solid #e8dfd0;">
            <p class="email-ink" style="margin:0;font-family:'Libre Caslon Display',Georgia,'Times New Roman',serif;font-size:22px;line-height:1.4;font-weight:400;color:#102436;-webkit-text-fill-color:#102436;">Cristo, el centro. Su Palabra, nuestra guía.</p>
        </td></tr>
    </table>
    <!--[if mso]></td></tr></table><![endif]-->
</td></tr></table>
</body></html>
