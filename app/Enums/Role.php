<?php

namespace App\Enums;

enum Role: string
{
    use EnumHelpers;

    case Admin = 'admin';
    case Moderator = 'moderator';
    case Instructor = 'instructor';
    case Evaluator = 'evaluator';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::Admin => __('Admin'),
            self::Moderator => __('Moderator'),
            self::Instructor => __('Instructor'),
            self::Evaluator => __('Evaluator'),
            self::Student => __('Student'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Admin => 'purple',
            self::Moderator => 'blue',
            self::Instructor => 'cyan',
            self::Evaluator => 'orange',
            self::Student => 'neutral',
        };
    }
}
