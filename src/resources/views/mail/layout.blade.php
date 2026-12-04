{{-- Layout maili strefy `polygon` (zone.mail.views): tabela ze stylami inline (klienty poczty nie czytają <style>), logo
organizacji, w której imieniu idzie mail ($mailLogo: Mail\MailLogo, osadzone w mailu), a bez niego nazwa aplikacji tekstem,
i stopka „wysłano automatycznie”. Treść w @section('content'). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin:0;padding:0;background:#f8fafc;color:#111827;font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;line-height:1.5;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;">
                    <tr>
                        @if (($mailLogo ?? null) instanceof \Simplysmart\Polygon\Mail\MailLogo)
                            <td style="padding:0 0 16px;text-align:center;"><img src="{{ $mailLogo->source($message ?? null) }}" alt="{{ $mailLogo->name }}" height="48" style="display:inline-block;max-width:240px;height:48px;width:auto;border:0;"></td>
                        @else
                            <td style="padding:0 0 16px;text-align:center;font-size:13px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#111827;">{{ config('app.name') }}</td>
                        @endif
                    </tr>
                    <tr>
                        <td style="padding:28px;background:#ffffff;border:1px solid #e5e7eb;border-radius:16px;font-size:15px;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 0 0;text-align:center;font-size:12px;color:#6b7280;">{{ text_email('layout.automatic') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
