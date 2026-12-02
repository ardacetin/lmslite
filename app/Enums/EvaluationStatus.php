<?php

namespace App\Enums;

enum EvaluationStatus: string
{
    use EnumHelpers;

    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Pass = 'pass';
    case Fail = 'fail';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::InProgress => __('In Progress'),
            self::Pass => __('Pass'),
            self::Fail => __('Fail'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'yellow',
            self::InProgress => 'blue',
            self::Pass => 'green',
            self::Fail => 'red',
        };
    }
}
