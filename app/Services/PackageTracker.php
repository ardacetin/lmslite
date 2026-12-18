<?php

namespace App\Services;

use App\Models\ContentPackage;
use App\Models\PackageAttempt;
use App\Models\User;

/**
 * Keeps a learner's SCORM / H5P attempt: stores what the package reports, works out a status
 * and score, and completes the lesson when the package says the learner is done.
 */
class PackageTracker
{
    /** Values the LMS supplies; a package may read them but never set them. */
    protected const READ_ONLY = [
        'cmi.core.student_id', 'cmi.core.student_name', 'cmi.core.credit', 'cmi.core.entry', 'cmi.core.total_time', 'cmi.core.lesson_mode',
        'cmi.launch_data', 'cmi.student_data.mastery_score', 'cmi.student_data.max_time_allowed', 'cmi.student_data.time_limit_action',
        'cmi.learner_id', 'cmi.learner_name', 'cmi.credit', 'cmi.entry', 'cmi.total_time', 'cmi.mode', 'cmi.completion_threshold',
        'cmi.scaled_passing_score', 'cmi.max_time_allowed', 'cmi.time_limit_action',
    ];

    protected const MAX_KEYS = 3000;

    protected const MAX_VALUE = 65536;

    public function __construct(protected ProgressService $progress) {}

    public function attemptFor(ContentPackage $package, User $user): PackageAttempt
    {
        return PackageAttempt::query()->firstOrCreate(['content_package_id' => $package->id, 'user_id' => $user->id]);
    }

    /**
     * The data model a SCORM package starts with: what it saved last time plus the values the LMS supplies.
     *
     * @return array<string, string>
     */
    public function scormData(ContentPackage $package, ?User $user, ?PackageAttempt $attempt): array
    {
        $saved = $attempt?->cmi['values'] ?? [];
        $name = $user?->name ?? __('Guest');
        $first = $attempt === null || $attempt->sessions === 0 && $saved === [];

        if ($package->type === ContentPackage::SCORM_2004) {
            $suspended = ($saved['cmi.exit'] ?? '') === 'suspend';
            $data = $saved + ['cmi.completion_status' => 'unknown', 'cmi.success_status' => 'unknown', 'cmi.location' => '', 'cmi.suspend_data' => ''];
            unset($data['cmi.exit'], $data['cmi.session_time']);

            return array_merge($data, [
                'cmi.learner_id' => (string) ($user?->id ?? 0),
                'cmi.learner_name' => $name,
                'cmi.credit' => 'credit',
                'cmi.mode' => 'normal',
                'cmi.entry' => $first ? 'ab-initio' : ($suspended ? 'resume' : ''),
                'cmi.total_time' => $this->isoDuration($attempt?->total_seconds ?? 0),
                'cmi.launch_data' => '',
            ]);
        }

        $suspended = ($saved['cmi.core.exit'] ?? '') === 'suspend';
        $data = $saved + ['cmi.core.lesson_status' => 'not attempted', 'cmi.core.lesson_location' => '', 'cmi.suspend_data' => '', 'cmi.core.score.raw' => ''];
        unset($data['cmi.core.exit'], $data['cmi.core.session_time']);

        // SCORM 1.2 asks for "Last, First".
        $parts = preg_split('/\s+/', trim($name)) ?: [$name];
        $last = count($parts) > 1 ? array_pop($parts) : '';

        return array_merge($data, [
            'cmi.core.student_id' => (string) ($user?->id ?? 0),
            'cmi.core.student_name' => $last !== '' ? $last.', '.implode(' ', $parts) : $name,
            'cmi.core.credit' => 'credit',
            'cmi.core.lesson_mode' => 'normal',
            'cmi.core.entry' => $first ? 'ab-initio' : ($suspended ? 'resume' : ''),
            'cmi.core.total_time' => $this->scorm12Duration($attempt?->total_seconds ?? 0),
            'cmi.launch_data' => '',
        ]);
    }

    /**
     * Stores values a SCORM package committed. `finish` is sent once per session (LMSFinish /
     * Terminate, or the page closing) and adds the session time to the total.
     *
     * @param  array<string, mixed>  $values
     */
    public function recordScorm(PackageAttempt $attempt, array $values, bool $finish): PackageAttempt
    {
        $package = $attempt->package;
        $stored = $attempt->cmi['values'] ?? [];

        foreach ($values as $key => $value) {
            if (! is_string($key) || ! preg_match('/^cmi\.[A-Za-z0-9_.]{1,250}$/', $key) || in_array($key, self::READ_ONLY, true)
                || str_contains($key, '._children') || str_ends_with($key, '._count') || ! is_scalar($value)) {
                continue;
            }
            if (! array_key_exists($key, $stored) && count($stored) >= self::MAX_KEYS) {
                continue;
            }
            $stored[$key] = mb_substr((string) $value, 0, self::MAX_VALUE);
        }

        $sessionKey = $package->type === ContentPackage::SCORM_2004 ? 'cmi.session_time' : 'cmi.core.session_time';
        if ($finish) {
            $attempt->total_seconds += min($this->seconds((string) ($stored[$sessionKey] ?? '')), 24 * 3600);
            $attempt->sessions++;
            unset($stored[$sessionKey]);
        }

        [$status, $score] = $package->type === ContentPackage::SCORM_2004 ? $this->status2004($stored) : $this->status12($stored);

        $attempt->cmi = ['values' => $stored];

        return $this->settle($attempt, $status, $score);
    }

    /**
     * Stores an H5P result (from its xAPI "completed" / "answered" statement for the whole content).
     *
     * @param  array{completed?: bool, success?: ?bool, raw?: ?float, max?: ?float, scaled?: ?float, seconds?: ?int}  $result
     */
    public function recordH5p(PackageAttempt $attempt, array $result): PackageAttempt
    {
        $score = null;
        if (isset($result['max']) && $result['max'] > 0 && isset($result['raw'])) {
            $score = $result['raw'] / $result['max'] * 100;
        } elseif (isset($result['scaled'])) {
            $score = $result['scaled'] * 100;
        }

        $status = match (true) {
            ($result['success'] ?? null) === true => 'passed',
            ($result['success'] ?? null) === false => 'failed',
            (bool) ($result['completed'] ?? false) => 'completed',
            default => 'incomplete',
        };

        $attempt->total_seconds += max(0, min((int) ($result['seconds'] ?? 0), 24 * 3600));
        $attempt->sessions++;
        $attempt->cmi = ['h5p' => array_intersect_key($result, array_flip(['completed', 'success', 'raw', 'max', 'scaled']))];

        return $this->settle($attempt, $status, $score);
    }

    /** Saves the attempt; a finished attempt is never set back, and a finished one completes the lesson. */
    protected function settle(PackageAttempt $attempt, string $status, ?float $score): PackageAttempt
    {
        $wasFinished = $attempt->isFinished();
        if (! $wasFinished || in_array($status, ['completed', 'passed'], true)) {
            // Failing a retry after passing keeps "passed"; any other change is taken as reported.
            $attempt->status = $wasFinished && $status === 'completed' && $attempt->status === 'passed' ? 'passed' : $status;
        }
        if ($score !== null) {
            $attempt->score = round(max(0, min(100, $score)), 2);
        }
        if ($attempt->isFinished() && ! $attempt->completed_at) {
            $attempt->completed_at = now();
        }
        $attempt->save();

        $package = $attempt->package;
        if ($attempt->isFinished() && $package->auto_complete) {
            $this->progress->markComplete($attempt->user, $package->lesson);
        }

        return $attempt;
    }

    /** @return array{0: string, 1: ?float} */
    protected function status12(array $values): array
    {
        $status = match ($values['cmi.core.lesson_status'] ?? 'not attempted') {
            'passed' => 'passed',
            'failed' => 'failed',
            'completed' => 'completed',
            'incomplete', 'browsed' => 'incomplete',
            default => 'not_attempted',
        };

        return [$status, $this->score($values['cmi.core.score.raw'] ?? null, $values['cmi.core.score.max'] ?? null, $values['cmi.core.score.min'] ?? null)];
    }

    /** @return array{0: string, 1: ?float} */
    protected function status2004(array $values): array
    {
        $success = $values['cmi.success_status'] ?? 'unknown';
        $completion = $values['cmi.completion_status'] ?? 'unknown';
        $status = match (true) {
            $success === 'passed' => 'passed',
            $success === 'failed' => 'failed',
            $completion === 'completed' => 'completed',
            $completion === 'incomplete' => 'incomplete',
            default => 'not_attempted',
        };

        $scaled = $values['cmi.score.scaled'] ?? null;
        $score = is_numeric($scaled) ? (float) $scaled * 100
            : $this->score($values['cmi.score.raw'] ?? null, $values['cmi.score.max'] ?? null, $values['cmi.score.min'] ?? null);

        return [$status, $score];
    }

    protected function score(mixed $raw, mixed $max, mixed $min): ?float
    {
        if (! is_numeric($raw)) {
            return null;
        }
        $min = is_numeric($min) ? (float) $min : 0.0;
        if (is_numeric($max) && (float) $max > $min) {
            return ((float) $raw - $min) / ((float) $max - $min) * 100;
        }

        return (float) $raw; // No range given: SCORM's default range is 0–100.
    }

    /** Seconds in a SCORM 1.2 time ("HHHH:MM:SS.SS") or a SCORM 2004 duration ("PT1H2M3.5S"). */
    public function seconds(string $time): int
    {
        if (preg_match('/^(\d{1,4}):(\d{2}):(\d{2})(\.\d+)?$/', $time, $m)) {
            return (int) $m[1] * 3600 + (int) $m[2] * 60 + (int) $m[3];
        }
        if (preg_match('/^P(?:(\d+)Y)?(?:(\d+)M)?(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+(?:\.\d+)?)S)?)?$/', $time, $m)) {
            return (int) (((int) ($m[3] ?? 0)) * 86400 + ((int) ($m[4] ?? 0)) * 3600 + ((int) ($m[5] ?? 0)) * 60 + (float) ($m[6] ?? 0));
        }

        return 0;
    }

    public function scorm12Duration(int $seconds): string
    {
        return sprintf('%04d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    public function isoDuration(int $seconds): string
    {
        return sprintf('PT%dH%dM%dS', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }
}
