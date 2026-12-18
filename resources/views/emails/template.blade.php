<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ setting('site_name') }}</title>
</head>
@php($brand = \App\Support\Brand::palette())
@php($brandLogo = \App\Support\Brand::logoUrl())
<body style="margin:0;padding:0;background:#f5f5f7;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Inter,Roboto,Helvetica,Arial,sans-serif;color:#171717;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f7;padding:32px 12px;">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
            <tr><td style="padding:0 4px 16px;">
                <table role="presentation" cellpadding="0" cellspacing="0"><tr>
                    @if ($brandLogo)
                        <td><img src="{{ $brandLogo }}" alt="{{ setting('site_name') }}" height="32" style="display:block;height:32px;width:auto;max-width:200px;border:0;"></td>
                    @else
                        <td style="width:32px;height:32px;border-radius:9px;background:linear-gradient(180deg,{{ $brand[500] }},{{ $brand[600] }});background-color:{{ $brand[600] }};color:#fff;font-size:16px;text-align:center;font-weight:700;">{{ mb_substr(setting('site_name'), 0, 1) }}</td>
                    @endif
                    @if (! $brandLogo || setting('logo_show_name'))
                        <td style="padding-left:10px;font-size:16px;font-weight:600;color:#171717;">{{ setting('site_name') }}</td>
                    @endif
                </tr></table>
            </td></tr>
            <tr><td style="background:#ffffff;border:1px solid #e5e5e5;border-radius:20px;padding:32px 28px;font-size:15px;line-height:1.65;">
                <div class="content">{!! \App\Support\EmailButtons::apply($html, $brand[600]) !!}</div>
            </td></tr>
            <tr><td style="padding:18px 8px 0;text-align:center;font-size:12px;line-height:1.6;color:#8a8a8a;">
                {{ setting('site_name') }} · <a href="{{ url('/') }}" style="color:#8a8a8a;">{{ parse_url(url('/'), PHP_URL_HOST) }}</a>
                @if ($unsubscribeUrl)
                    <br><a href="{{ $unsubscribeUrl }}" style="color:#8a8a8a;">{{ $unsubscribeLabel ?? __('Unsubscribe from reminder and announcement emails') }}</a>
                @endif
            </td></tr>
        </table>
    </td></tr>
</table>
<style>
    .content a { color:{{ $brand[600] }}; }
    .content p { margin:0 0 14px; }
    .content ul, .content ol { margin:0 0 14px; padding-left:22px; }
    .content h1, .content h2, .content h3 { margin:0 0 12px; line-height:1.3; }
</style>
</body>
</html>
