<?php

namespace App\Enums;

enum LiveClassProvider: string
{
    use EnumHelpers;

    case Zoom = 'zoom';
    case Meet = 'meet';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Zoom => __('Zoom'),
            self::Meet => __('Google Meet'),
            self::Other => __('Other'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Zoom => 'blue',
            self::Meet => 'green',
            self::Other => 'neutral',
        };
    }
}
