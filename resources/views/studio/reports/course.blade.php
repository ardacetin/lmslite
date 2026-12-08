@php($brand = \App\Support\Brand::palette())
@php($brandLogo = \App\Support\Brand::logoPath())
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 16mm 14mm 18mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; color: #171717; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        h2 { font-size: 12px; margin: 18px 0 6px; color: {{ $brand[700] }}; }
        .muted { color: #737373; }
        .brand { font-size: 9px; letter-spacing: 2px; text-transform: uppercase; color: {{ $brand[600] }}; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; background: {{ $brand[50] }}; color: #3f3f46; font-weight: bold; padding: 5px 6px; border-bottom: 1px solid {{ $brand[200] }}; }
        td { padding: 4px 6px; border-bottom: 1px solid #e5e5e5; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .cards td { border: 1px solid #e5e5e5; padding: 8px; width: 25%; }
        .cards .v { font-size: 16px; font-weight: bold; }
        .cards .l { color: #737373; font-size: 8.5px; text-transform: uppercase; letter-spacing: .5px; }
        .bar { height: 5px; background: #e5e5e5; border-radius: 3px; }
        .bar span { display: block; height: 5px; background: {{ $brand[500] }}; border-radius: 3px; }
        footer { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 8px; color: #a3a3a3; text-align: right; }
    </style>
</head>
<body>
<footer>{{ setting('site_name') }} · {{ $summary['generated_at']->translatedFormat('d F Y H:i') }}</footer>

@if ($brandLogo)<img src="{{ $brandLogo }}" alt="" style="height: 9mm; max-width: 50mm; margin-bottom: 2mm;">@endif
<div class="brand">{{ setting('site_name') }} · {{ __('Course report') }}</div>
<h1>{{ $course->title }}</h1>
<div class="muted">{{ $course->instructors->pluck('name')->join(', ') }}@if($course->category) · {{ $course->category->name }}@endif · {{ $course->published ? __('Published') : $course->status->label() }}</div>

<table class="cards" style="margin-top: 12px;">
    <tr>
        <td><div class="v">{{ $summary['students'] }}</div><div class="l">{{ __('Students') }}</div></td>
        <td><div class="v">{{ $summary['completed'] }}</div><div class="l">{{ __('Completed') }} (%{{ $summary['completion_rate'] }})</div></td>
        <td><div class="v">%{{ $summary['average_progress'] }}</div><div class="l">{{ __('Average progress') }}</div></td>
        <td><div class="v">{{ $summary['certificates'] }}</div><div class="l">{{ __('Certificates issued') }}</div></td>
    </tr>
    <tr>
        <td><div class="v">{{ $summary['lessons'] }}</div><div class="l">{{ __('Lessons') }} · {{ $summary['chapters'] }} {{ __('Chapters') }}</div></td>
        <td><div class="v">{{ $summary['rating'] ?: '—' }}</div><div class="l">{{ __('Rating') }} ({{ $summary['reviews'] }})</div></td>
        <td><div class="v">%{{ $summary['quiz_average'] }}</div><div class="l">{{ __('Average score') }} · {{ $summary['quiz_attempts'] }} {{ __('Attempts') }}</div></td>
        <td><div class="v">%{{ $summary['assignment_pass_rate'] }}</div><div class="l">{{ __('Assignment pass rate') }} · {{ $summary['assignment_submissions'] }}</div></td>
    </tr>
</table>

<h2>{{ __('Students') }}</h2>
@if ($students->isEmpty())
    <p class="muted">{{ __('No students yet') }}</p>
@else
    <table>
        <thead><tr><th style="width: 18%">{{ __('Full name') }}</th><th style="width: 24%">{{ __('Email') }}</th><th>{{ __('Enrolled') }}</th><th style="width: 22%">{{ __('Progress') }}</th><th class="num">{{ __('Lessons') }}</th><th class="num">{{ __('Quiz average') }}</th><th>{{ __('Completed on') }}</th></tr></thead>
        <tbody>
        @foreach ($students as $s)
            <tr>
                <td>{{ $s['name'] }}@if($s['certificate']) ★@endif</td>
                <td class="muted">{{ $s['email'] }}</td>
                <td>{{ $s['enrolled_at']->format('d.m.Y') }}</td>
                <td><div class="bar"><span style="width: {{ $s['progress'] }}%"></span></div><div class="muted">%{{ round($s['progress']) }}</div></td>
                <td class="num">{{ $s['lessons_done'] }}/{{ $s['lessons_total'] }}</td>
                <td class="num">{{ is_null($s['quiz_average']) ? '—' : '%'.$s['quiz_average'] }}</td>
                <td>{{ $s['completed_at']?->format('d.m.Y') ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="muted">★ {{ __('Certificate') }}</p>
@endif

<h2>{{ __('Lessons') }}</h2>
<table>
    <thead><tr><th>{{ __('Chapter') }}</th><th>{{ __('Lesson') }}</th><th class="num">{{ __('Completed by') }}</th><th style="width: 25%">{{ __('Completion rate') }}</th></tr></thead>
    <tbody>
    @foreach ($lessons as $l)
        <tr><td class="muted">{{ $l['chapter'] }}</td><td>{{ $l['lesson'] }}</td><td class="num">{{ $l['completed'] }}</td><td><div class="bar"><span style="width: {{ min(100, $l['rate']) }}%"></span></div><div class="muted">%{{ $l['rate'] }}</div></td></tr>
    @endforeach
    </tbody>
</table>

@if ($quizzes->isNotEmpty())
    <h2>{{ __('Quizzes') }}</h2>
    <table>
        <thead><tr><th>{{ __('Quiz') }}</th><th class="num">{{ __('Questions') }}</th><th class="num">{{ __('Attempts') }}</th><th class="num">{{ __('Learners') }}</th><th class="num">{{ __('Average score') }}</th><th class="num">{{ __('Pass rate') }}</th></tr></thead>
        <tbody>
        @foreach ($quizzes as $q)
            <tr><td>{{ $q['quiz'] }}</td><td class="num">{{ $q['questions'] }}</td><td class="num">{{ $q['attempts'] }}</td><td class="num">{{ $q['learners'] }}</td><td class="num">%{{ $q['average'] }}</td><td class="num">%{{ $q['pass_rate'] }}</td></tr>
        @endforeach
        </tbody>
    </table>
@endif
</body>
</html>
