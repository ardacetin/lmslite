<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #171717; }
        .page { position: relative; width: 297mm; height: 210mm; box-sizing: border-box; padding: 18mm; background: #ffffff; }
        .frame { position: absolute; top: 10mm; left: 10mm; right: 10mm; bottom: 10mm; border: 2px solid #2563eb; border-radius: 6mm; }
        .inner { position: absolute; top: 13mm; left: 13mm; right: 13mm; bottom: 13mm; border: 1px solid #bfdbfe; border-radius: 4mm; }
        .content { position: relative; text-align: center; padding-top: 18mm; }
        .brand { font-size: 13px; letter-spacing: 3px; text-transform: uppercase; color: #2563eb; font-weight: bold; }
        .kicker { margin-top: 10mm; font-size: 12px; letter-spacing: 4px; text-transform: uppercase; color: #737373; }
        .lead { margin-top: 8mm; font-size: 14px; color: #525252; }
        .name { margin-top: 4mm; font-size: 40px; font-weight: bold; }
        .title { margin-top: 4mm; font-size: 24px; color: #1d4ed8; font-weight: bold; }
        .meta { position: absolute; left: 30mm; right: 30mm; bottom: 28mm; }
        .meta td { width: 33%; vertical-align: bottom; font-size: 12px; color: #525252; }
        .meta .label { font-size: 10px; letter-spacing: 1px; text-transform: uppercase; color: #a3a3a3; }
        .meta .value { margin-top: 1.5mm; font-size: 13px; color: #171717; }
        .line { border-top: 1px solid #d4d4d4; padding-top: 2mm; }
        .verify { position: absolute; left: 0; right: 0; bottom: 16mm; text-align: center; font-size: 9px; color: #a3a3a3; }
    </style>
</head>
<body>
<div class="page">
    <div class="frame"></div>
    <div class="inner"></div>
    <div class="content">
        <div class="brand">{{ setting('site_name') }}</div>
        <div class="kicker">{{ __('Certificate of Completion') }}</div>
        <div class="lead">{{ __('This is to certify that') }}</div>
        <div class="name">{{ $certificate->user->name }}</div>
        <div class="lead">{{ __('has successfully completed') }}</div>
        <div class="title">{{ $certificate->title() }}</div>
    </div>
    <table class="meta" width="100%">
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
</div>
</body>
</html>
