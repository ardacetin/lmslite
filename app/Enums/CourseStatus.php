<?php

namespace App\Enums;

enum CourseStatus: string
{
    use EnumHelpers;

    case Draft = 'draft';
    case UnderReview = 'under_review';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::UnderReview => __('Under Review'),
            self::Approved => __('Approved'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::UnderReview => 'yellow',
            self::Approved => 'green',
        };
    }
}
