<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $subject ?? config('app.name') }}</title>
    <!--[if mso]>
    <style type="text/css">
        table, td { font-family: Arial, Helvetica, sans-serif !important; }
    </style>
    <![endif]-->
    <style>
        body {
            margin: 0;
            padding: 0;
            width: 100% !important;
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
            background-color: #eef2f0;
            color: #1f2937;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 16px;
            line-height: 1.55;
        }
        img { border: 0; outline: none; text-decoration: none; max-width: 100%; height: auto; }
        a { color: #0f766e; }
        .email-shell { width: 100%; background-color: #eef2f0; padding: 28px 12px; }
        .email-card {
            width: 100%;
            max-width: 560px;
            background-color: #ffffff;
            border: 1px solid #d7e0db;
            border-radius: 12px;
            overflow: hidden;
        }
        .email-brand {
            background-color: #0f766e;
            padding: 22px 28px;
            text-align: left;
        }
        .email-brand__name {
            margin: 0;
            color: #ffffff;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 0.01em;
            line-height: 1.3;
        }
        .email-brand__tag {
            margin: 4px 0 0;
            color: #ccfbf1;
            font-size: 12px;
            font-weight: 400;
        }
        .email-body {
            padding: 28px;
            color: #1f2937;
        }
        .email-body p { margin: 0 0 14px; }
        .email-body p:last-child { margin-bottom: 0; }
        .email-kicker {
            margin: 0 0 8px;
            color: #0f766e;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }
        .email-title {
            margin: 0 0 12px;
            color: #111827;
            font-size: 22px;
            font-weight: 700;
            line-height: 1.3;
        }
        .email-lead {
            margin: 0 0 20px;
            color: #4b5563;
            font-size: 15px;
        }
        .event-card {
            margin: 0 0 22px;
            border: 1px solid #d7e0db;
            border-left: 4px solid #0f766e;
            border-radius: 10px;
            background-color: #f7faf8;
            padding: 16px 18px;
        }
        .event-card__type {
            margin: 0 0 10px;
            color: #111827;
            font-size: 17px;
            font-weight: 700;
        }
        .event-meta {
            width: 100%;
            border-collapse: collapse;
        }
        .event-meta td {
            padding: 4px 0;
            vertical-align: top;
            font-size: 14px;
            color: #374151;
        }
        .event-meta__label {
            width: 72px;
            color: #6b7280;
            font-weight: 600;
            padding-right: 10px;
        }
        .event-note {
            margin: 12px 0 0;
            padding-top: 12px;
            border-top: 1px solid #e5ebe7;
            color: #4b5563;
            font-size: 14px;
        }
        .btn {
            display: inline-block;
            background-color: #0f766e;
            color: #ffffff !important;
            text-decoration: none !important;
            font-size: 14px;
            font-weight: 700;
            line-height: 1;
            padding: 14px 22px;
            border-radius: 8px;
        }
        .btn:hover { background-color: #0d9488; }
        .email-footer {
            padding: 16px 28px 22px;
            border-top: 1px solid #e5ebe7;
            color: #6b7280;
            font-size: 12px;
            line-height: 1.5;
            text-align: left;
        }
    </style>
</head>
<body>
    <table role="presentation" class="email-shell" cellpadding="0" cellspacing="0" border="0" width="100%">
        <tr>
            <td align="center">
                <table role="presentation" class="email-card" cellpadding="0" cellspacing="0" border="0" width="560">
                    <tr>
                        <td class="email-brand">
                            <p class="email-brand__name">{{ config('app.name') }}</p>
                            <p class="email-brand__tag">Living &amp; support operations</p>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-body">
                            {!! $content ?? '' !!}
                        </td>
                    </tr>
                    <tr>
                        <td class="email-footer">
                            This message was sent by {{ config('app.name') }}. Please do not reply directly to this email.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
