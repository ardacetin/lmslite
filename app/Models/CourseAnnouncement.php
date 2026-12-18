<?php

namespace App\Models;

use App\Support\RichText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseAnnouncement extends Model
{
    protected $fillable = ['course_id', 'user_id', 'title', 'body'];

    protected static function booted(): void
    {
        static::saving(fn (self $announcement) => $announcement->body = RichText::sanitize($announcement->body));
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getBodyHtmlAttribute(): string
    {
        return RichText::sanitize($this->body);
    }

    /** Where learners read it: the course's announcement list, scrolled to this one. */
    public function url(): string
    {
        return route('courses.announcements', $this->course).'#announcement-'.$this->id;
    }
}
