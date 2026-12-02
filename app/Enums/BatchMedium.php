<?php

namespace App\Enums;

enum BatchMedium: string
{
    use EnumHelpers;

    case Online = 'online';
    case Offline = 'offline';

    public function label(): string
    {
        return match ($this) {
            self::Online => __('Online'),
            self::Offline => __('Offline'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Online => 'blue',
            self::Offline => 'orange',
        };
    }
}
