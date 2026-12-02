<?php

namespace App\Enums;

enum AssignmentType: string
{
    use EnumHelpers;

    case Document = 'document';
    case Pdf = 'pdf';
    case Url = 'url';
    case Image = 'image';
    case Text = 'text';

    public function label(): string
    {
        return match ($this) {
            self::Document => __('Document'),
            self::Pdf => __('PDF'),
            self::Url => __('URL'),
            self::Image => __('Image'),
            self::Text => __('Text'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Document => 'blue',
            self::Pdf => 'rose',
            self::Url => 'cyan',
            self::Image => 'purple',
            self::Text => 'neutral',
        };
    }
}
