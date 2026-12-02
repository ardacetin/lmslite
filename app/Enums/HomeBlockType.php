<?php

namespace App\Enums;

enum HomeBlockType: string
{
    use EnumHelpers;

    case Text = 'text';
    case Tagline = 'tagline';
    case Steps = 'steps';
    case Faq = 'faq';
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
            self::Tagline => __('Large tagline'),
            self::Steps => __('How it works'),
            self::Faq => __('Frequently asked questions'),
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
            self::Text, self::TextImage, self::Tagline => 'blue',
            self::Steps, self::Faq => 'purple',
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
            self::Tagline => 'ri-font-size-2',
            self::Steps => 'ri-list-ordered-2',
            self::Faq => 'ri-question-answer-line',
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

    /** Blocks edited as a list of items, and how many they take. */
    public function maxItems(): int
    {
        return match ($this) {
            self::Features, self::Steps => 6,
            self::Faq => 12,
            default => 0,
        };
    }

    /** Blocks that list records from the database and take an item limit. */
    public function isDynamic(): bool
    {
        return in_array($this, [self::Courses, self::Batches, self::Posts, self::Testimonials], true);
    }
}
