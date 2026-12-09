<?php

namespace App\Enums;

enum SignupFieldType: string
{
    use EnumHelpers;

    case Text = 'text';
    case Textarea = 'textarea';
    case Number = 'number';
    case Phone = 'phone';
    case Date = 'date';
    case Select = 'select';
    case Radio = 'radio';
    case Checkboxes = 'checkboxes';
    case Consent = 'consent';

    public function label(): string
    {
        return match ($this) {
            self::Text => __('Short answer'),
            self::Textarea => __('Long answer'),
            self::Number => __('Number'),
            self::Phone => __('Phone'),
            self::Date => __('Date'),
            self::Select => __('Dropdown'),
            self::Radio => __('Single choice'),
            self::Checkboxes => __('Multiple choice'),
            self::Consent => __('Checkbox (confirmation)'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Text => 'ri-input-field',
            self::Textarea => 'ri-text-block',
            self::Number => 'ri-hashtag',
            self::Phone => 'ri-phone-line',
            self::Date => 'ri-calendar-line',
            self::Select => 'ri-dropdown-list',
            self::Radio => 'ri-radio-button-line',
            self::Checkboxes => 'ri-checkbox-multiple-line',
            self::Consent => 'ri-checkbox-line',
        };
    }

    /** Types whose answers come from a list of options set by the admin. */
    public function hasOptions(): bool
    {
        return in_array($this, [self::Select, self::Radio, self::Checkboxes], true);
    }
}
