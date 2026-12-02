<?php

namespace App\Enums;

enum AssignmentStatus: string
{
    use EnumHelpers;

    case NotGraded = 'not_graded';
    case Pass = 'pass';
    case Fail = 'fail';
    case NotApplicable = 'not_applicable';

    public function label(): string
    {
        return match ($this) {
            self::NotGraded => __('Not Graded'),
            self::Pass => __('Pass'),
            self::Fail => __('Fail'),
            self::NotApplicable => __('Not Applicable'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NotGraded => 'yellow',
            self::Pass => 'green',
            self::Fail => 'red',
            self::NotApplicable => 'neutral',
        };
    }
}
