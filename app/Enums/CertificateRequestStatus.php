<?php

namespace App\Enums;

enum CertificateRequestStatus: string
{
    use EnumHelpers;

    case Upcoming = 'upcoming';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Upcoming => __('Upcoming'),
            self::Completed => __('Completed'),
            self::Cancelled => __('Cancelled'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Upcoming => 'blue',
            self::Completed => 'green',
            self::Cancelled => 'neutral',
        };
    }
}
