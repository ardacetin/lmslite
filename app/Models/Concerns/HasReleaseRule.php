<?php

namespace App\Models\Concerns;

use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Drip release for chapters and lessons: content opens on a fixed date (release_at) or a number of
 * days after the learner enrolled (release_after_days). The studio forms send `release_mode` with them.
 */
trait HasReleaseRule
{
    /** The rule set on this record itself: ['at' => Carbon] or ['days' => int]; null when there is none. */
    public function ownReleaseRule(): ?array
    {
        if ($this->release_at) {
            return ['at' => $this->release_at];
        }

        return $this->release_after_days !== null ? ['days' => (int) $this->release_after_days] : null;
    }

    /** Short description of the own rule for the studio, e.g. "From 21 Dec 2026, 09:00" or "3 days after enrolling". */
    public function releaseSummary(): ?string
    {
        $rule = $this->ownReleaseRule();

        return match (true) {
            isset($rule['at']) => __('From :date', ['date' => $rule['at']->translatedFormat('d M Y, H:i')]),
            isset($rule['days']) => trans_choice(':count day after enrolling|:count days after enrolling', $rule['days']),
            default => null,
        };
    }

    public function releaseMode(): string
    {
        return match (true) {
            $this->release_at !== null => 'date',
            $this->release_after_days !== null => 'days',
            default => 'none',
        };
    }

    public static function releaseValidation(): array
    {
        return [
            'release_mode' => ['nullable', Rule::in(['none', 'date', 'days'])],
            'release_at' => ['nullable', 'required_if:release_mode,date', 'date'],
            'release_after_days' => ['nullable', 'required_if:release_mode,days', 'integer', 'min:1', 'max:3650'],
        ];
    }

    /** Column values for validated form data; nothing when the form did not include the release fields. */
    public static function releaseAttributes(array $data): array
    {
        if (! array_key_exists('release_mode', $data)) {
            return [];
        }
        $mode = $data['release_mode'] ?? 'none';

        return [
            'release_at' => $mode === 'date' ? Carbon::parse($data['release_at']) : null,
            'release_after_days' => $mode === 'days' ? (int) $data['release_after_days'] : null,
        ];
    }
}
