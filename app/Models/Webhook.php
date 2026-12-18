<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** An outgoing webhook: subscribed LMS events are POSTed to its URL, signed with its secret. */
class Webhook extends Model
{
    public const EVENTS = [
        'enrollment.created',
        'lesson.completed',
        'course.completed',
        'quiz.submitted',
        'assignment.graded',
        'certificate.issued',
        'user.created',
    ];

    /** Consecutive failed deliveries after which the hook is switched off. */
    public const MAX_FAILURES = 20;

    /** Deliveries kept in the log per hook. */
    public const KEEP_DELIVERIES = 100;

    protected $fillable = ['url', 'secret', 'events', 'active', 'created_by'];

    protected $hidden = ['secret'];

    protected $attributes = ['active' => true, 'failure_count' => 0];

    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
            'events' => 'array',
            'active' => 'boolean',
            'last_delivered_at' => 'datetime',
            'auto_disabled_at' => 'datetime',
        ];
    }

    public static function newSecret(): string
    {
        return 'whsec_'.Str::random(40);
    }

    /** Event names with their labels, for the admin form. */
    public static function eventOptions(): array
    {
        return [
            'enrollment.created' => __('A learner is enrolled in a course'),
            'lesson.completed' => __('A learner completes a lesson'),
            'course.completed' => __('A learner completes a course'),
            'quiz.submitted' => __('A quiz is submitted'),
            'assignment.graded' => __('An assignment is graded'),
            'certificate.issued' => __('A certificate is issued'),
            'user.created' => __('A user account is created'),
        ];
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class)->latest('id');
    }

    public function listensTo(string $event): bool
    {
        return in_array($event, $this->events ?? [], true);
    }
}
