<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Lesson extends Model
{
    use HasFactory, HasSlug;

    protected $fillable = [
        'course_id', 'chapter_id', 'title', 'slug', 'body', 'instructor_notes', 'video_url',
        'attachment_path', 'attachment_name', 'include_in_preview', 'quiz_id', 'assignment_id', 'position',
    ];

    protected function casts(): array
    {
        return ['include_in_preview' => 'boolean'];
    }

    /** Lessons are addressed by id in the studio; learner URLs bind `{lesson:slug}` explicitly. */
    public function getRouteKeyName(): string
    {
        return 'id';
    }

    protected function slugScope($query)
    {
        return $query->where('course_id', $this->course_id);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /** SCORM or H5P package shown in the lesson. */
    public function package(): HasOne
    {
        return $this->hasOne(ContentPackage::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function getBodyHtmlAttribute(): string
    {
        return Markdown::render($this->body);
    }

    public function getVideoEmbedUrlAttribute(): ?string
    {
        return Markdown::embedUrl($this->video_url);
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment_path ? route('lessons.attachment', [$this->course, $this]) : null;
    }

    /** Disk holding the attachment: private "local"; older uploads may still be on "public". */
    public function attachmentDisk(): string
    {
        return $this->attachment_path && ! Storage::disk('local')->exists($this->attachment_path)
            && Storage::disk('public')->exists($this->attachment_path) ? 'public' : 'local';
    }

    public function isCompletedBy(?User $user): bool
    {
        return $user && $this->progress()->where('user_id', $user->id)->exists();
    }
}
