<?php

namespace App\Enums;

enum QuizSubmissionStatus: string
{
    use EnumHelpers;

    case PendingReview = 'pending_review';
    case Graded = 'graded';

    public function label(): string
    {
        return match ($this) {
            self::PendingReview => __('Pending Review'),
            self::Graded => __('Graded'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PendingReview => 'yellow',
            self::Graded => 'green',
        };
    }
}
