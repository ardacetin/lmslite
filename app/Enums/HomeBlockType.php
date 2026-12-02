<?php

namespace App\Enums;

enum HomeBlockType: string
{
    use EnumHelpers;

    case Text = 'text';
    case TextImage = 'text_image';
    case Features = 'features';
    case Stats = 'stats';
    case Courses = 'courses';
    case Batches = 'batches';
    case Posts = 'posts';
    case Testimonials = 'testimonials';
    case Cta = 'cta';

    public function label(): string
    {
        return match ($this) {
            self::Text => __('Text'),
            self::TextImage => __('Text with image'),
            self::Features => __('Feature cards'),
            self::Stats => __('Statistics'),
            self::Courses => __('Courses'),
            self::Batches => __('Upcoming batches'),
            self::Posts => __('Latest blog posts'),
            self::Testimonials => __('Learner reviews'),
            self::Cta => __('Call to action'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Text, self::TextImage => 'blue',
            self::Features => 'purple',
            self::Stats => 'cyan',
            self::Courses, self::Batches, self::Posts => 'green',
            self::Testimonials => 'yellow',
            self::Cta => 'orange',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Text => 'ri-text',
            self::TextImage => 'ri-image-line',
            self::Features => 'ri-layout-grid-line',
            self::Stats => 'ri-bar-chart-2-line',
            self::Courses => 'ri-book-open-line',
            self::Batches => 'ri-group-line',
            self::Posts => 'ri-article-line',
            self::Testimonials => 'ri-chat-quote-line',
            self::Cta => 'ri-megaphone-line',
        };
    }

    /** Blocks that list records from the database and take an item limit. */
    public function isDynamic(): bool
    {
        return in_array($this, [self::Courses, self::Batches, self::Posts, self::Testimonials], true);
    }
}
