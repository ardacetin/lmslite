<?php

namespace App\Enums;

enum QuestionType: string
{
    use EnumHelpers;

    case Single = 'single';
    case Multiple = 'multiple';
    case UserInput = 'user_input';
    case OpenEnded = 'open_ended';

    public function label(): string
    {
        return match ($this) {
            self::Single => __('Single Choice'),
            self::Multiple => __('Multiple Choice'),
            self::UserInput => __('Short Answer'),
            self::OpenEnded => __('Open Ended'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Single => 'blue',
            self::Multiple => 'purple',
            self::UserInput => 'cyan',
            self::OpenEnded => 'orange',
        };
    }
}
