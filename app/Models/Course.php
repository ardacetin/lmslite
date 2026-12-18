<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Course extends Model
{
    use HasFactory, HasSlug;

    protected $fillable = [
        'title', 'slug', 'short_introduction', 'description', 'image', 'video_link', 'category_id', 'tags',
        'status', 'published', 'published_at', 'featured', 'upcoming', 'enforce_lesson_completion',
        'disable_self_learning', 'enable_certification', 'evaluation_required', 'evaluator_id', 'created_by',
        'show_instructors', 'show_lesson_count', 'show_learner_count', 'show_rating', 'ratings_open', 'reviews_open', 'show_reviews', 'questions_open',
    ];

    /** What the course page shows, and whether it takes star ratings, written reviews and lesson questions. Everything is on by default. */
    public const DISPLAY_OPTIONS = ['show_instructors', 'show_lesson_count', 'show_learner_count', 'show_rating', 'ratings_open', 'reviews_open', 'show_reviews', 'questions_open'];

    protected $attributes = [
        'show_instructors' => true, 'show_lesson_count' => true, 'show_learner_count' => true,
        'show_rating' => true, 'ratings_open' => true, 'reviews_open' => true, 'show_reviews' => true, 'questions_open' => true,
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'status' => CourseStatus::class,
            'published' => 'boolean',
            'published_at' => 'datetime',
            'featured' => 'boolean',
            'upcoming' => 'boolean',
            'enforce_lesson_completion' => 'boolean',
            'disable_self_learning' => 'boolean',
            'enable_certification' => 'boolean',
            'evaluation_required' => 'boolean',
            'rating' => 'float',
            ...array_fill_keys(self::DISPLAY_OPTIONS, 'boolean'),
        ];
    }

    /* --------------------------------------------------------------- scopes */

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true);
    }

    /** Courses a user may see in listings: published, or ones they teach. */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user?->isModerator()) {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->where('published', true);
            if ($user) {
                $q->orWhereHas('instructors', fn ($i) => $i->whereKey($user->id));
            }
        });
    }

    /* ------------------------------------------------------------ relations */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_instructor');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('position');
    }

    protected static function booted(): void
    {
        // Lessons go with a cascading foreign key, which skips model events: remove their package files here.
        static::deleting(fn (self $model) => ContentPackage::query()->whereIn('lesson_id', $model->lessons()->select('id'))->get()->each->delete());
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'enrollments')->withPivot(['progress', 'completed_at'])->withTimestamps();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(CourseReview::class)->latest();
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(CourseAnnouncement::class)->latest()->latest('id');
    }

    public function lessonQuestions(): HasMany
    {
        return $this->hasMany(LessonQuestion::class);
    }

    public function relatedCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'related_courses', 'course_id', 'related_course_id');
    }

    /** Courses a learner must complete before enrolling in this one by themselves. */
    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_prerequisites', 'course_id', 'prerequisite_id');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function batches(): BelongsToMany
    {
        return $this->belongsToMany(Batch::class, 'batch_course');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    /* -------------------------------------------------------------- helpers */

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return str_starts_with($this->image, 'http') ? $this->image : Storage::disk('public')->url($this->image);
    }

    public function isInstructor(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->relationLoaded('instructors')
            ? $this->instructors->contains('id', $user->id)
            : $this->instructors()->whereKey($user->id)->exists();
    }

    /** Lessons in curriculum order (chapter position, then lesson position). */
    public function orderedLessons()
    {
        return Lesson::query()
            ->where('lessons.course_id', $this->id)
            ->join('chapters', 'chapters.id', '=', 'lessons.chapter_id')
            ->orderBy('chapters.position')->orderBy('lessons.position')->orderBy('lessons.id')
            ->select('lessons.*')
            ->get();
    }

    public function firstLesson(): ?Lesson
    {
        return $this->orderedLessons()->first();
    }

    public function refreshCounters(): void
    {
        $this->forceFill([
            'lessons_count' => $this->lessons()->count(),
            'enrollments_count' => $this->enrollments()->count(),
            'rating' => round((float) $this->reviews()->avg('rating'), 2),
        ])->saveQuietly();
    }
}
