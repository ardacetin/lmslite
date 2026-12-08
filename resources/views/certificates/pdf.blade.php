@php($brand = \App\Support\Brand::palette())
@php($brandLogo = \App\Support\Brand::logoPath())
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; size: a4 landscape; }
        html, body { margin: 0; padding: 0; font-family: 'DejaVu Sans', sans-serif; color: #171717; }
        .frame { position: fixed; top: 10mm; left: 10mm; right: 10mm; bottom: 10mm; border: 2px solid {{ $brand[600] }}; border-radius: 6mm; }
        .inner { position: fixed; top: 13mm; left: 13mm; right: 13mm; bottom: 13mm; border: 1px solid {{ $brand[200] }}; border-radius: 4mm; }
        .content { position: fixed; top: 32mm; left: 25mm; right: 25mm; text-align: center; }
        .brand { font-size: 13px; letter-spacing: 3px; text-transform: uppercase; color: {{ $brand[600] }}; font-weight: bold; }
        .kicker { margin-top: 9mm; font-size: 12px; letter-spacing: 4px; text-transform: uppercase; color: #737373; }
        .lead { margin-top: 8mm; font-size: 14px; color: #525252; }
        .name { margin-top: 4mm; font-size: 38px; font-weight: bold; }
        .title { margin-top: 4mm; font-size: 24px; color: {{ $brand[700] }}; font-weight: bold; }
        .meta { position: fixed; left: 30mm; right: 30mm; bottom: 40mm; width: 237mm; }
        .meta td { width: 33%; vertical-align: bottom; font-size: 12px; color: #525252; }
        .meta .label { font-size: 10px; letter-spacing: 1px; text-transform: uppercase; color: #a3a3a3; }
        .meta .value { margin-top: 1.5mm; font-size: 13px; color: #171717; }
        .line { border-top: 1px solid #d4d4d4; padding-top: 2mm; }
        .verify { position: fixed; left: 0; right: 0; bottom: 17mm; text-align: center; font-size: 9px; color: #a3a3a3; }
    </style>
</head>
<body>
    <div class="frame"></div>
    <div class="inner"></div>
    <div class="content">
        @if ($brandLogo)<div><img src="{{ $brandLogo }}" alt="" style="height: 14mm; max-width: 70mm;"></div>@endif
        @if (! $brandLogo || setting('logo_show_name'))<div class="brand" @if ($brandLogo) style="margin-top: 3mm;" @endif>{{ setting('site_name') }}</div>@endif
        <div class="kicker">{{ __('Certificate of Completion') }}</div>
        <div class="lead">{{ __('This is to certify that') }}</div>
        <div class="name">{{ $certificate->user->name }}</div>
        <div class="lead">{{ __('has successfully completed') }}</div>
        <div class="title">{{ $certificate->title() }}</div>
    </div>
    <table class="meta">
        <tr>
            <td style="text-align: left;">
                <div class="line"><div class="label">{{ __('Issue date') }}</div><div class="value">{{ $certificate->issue_date->translatedFormat('d F Y') }}</div></div>
            </td>
            <td style="text-align: center;">
                @if ($certificate->expiry_date)
                    <div class="line"><div class="label">{{ __('Valid until') }}</div><div class="value">{{ $certificate->expiry_date->translatedFormat('d F Y') }}</div></div>
                @endif
            </td>
            <td style="text-align: right;">
                <div class="line">
                    @if (setting('certificate_signatory'))
                        <div class="label">{{ setting('certificate_signatory_title') ?: __('Signatory') }}</div><div class="value">{{ setting('certificate_signatory') }}</div>
                    @elseif ($certificate->evaluator)
                        <div class="label">{{ __('Evaluator') }}</div><div class="value">{{ $certificate->evaluator->name }}</div>
                    @elseif ($certificate->course?->instructors->isNotEmpty())
                        <div class="label">{{ __('Instructor') }}</div><div class="value">{{ $certificate->course->instructors->pluck('name')->join(', ') }}</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>
    <div class="verify">{{ __('Verify at') }} {{ route('certificates.show', $certificate) }} · ID {{ $certificate->uuid }}</div>
</body>
</html>
