<?php

namespace App\Models;

use App\Enums\BatchMedium;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Batch extends Model
{
    use HasFactory, HasSlug;

    protected $fillable = [
        'title', 'slug', 'description', 'batch_details', 'image', 'category_id', 'start_date', 'end_date', 'start_time', 'end_time',
        'timezone', 'medium', 'seat_count', 'allow_self_enrollment', 'last_enrollment_date', 'published', 'certification',
        'evaluation_required', 'evaluation_end_date', 'show_live_class', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'last_enrollment_date' => 'date',
            'evaluation_end_date' => 'date',
            'medium' => BatchMedium::class,
            'allow_self_enrollment' => 'boolean',
            'published' => 'boolean',
            'certification' => 'boolean',
            'evaluation_required' => 'boolean',
            'show_live_class' => 'boolean',
            'seat_count' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true);
    }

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

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'batch_course')->withPivot(['id', 'position'])->orderByPivot('position');
    }

    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'batch_instructor');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(BatchEnrollment::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'batch_enrollments')->withTimestamps();
    }

    public function liveClasses(): HasMany
    {
        return $this->hasMany(LiveClass::class)->orderBy('starts_at');
    }

    public function timetable(): HasMany
    {
        return $this->hasMany(BatchTimetable::class)->orderBy('date')->orderBy('start_time');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(BatchAssessment::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(BatchFeedback::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return str_starts_with($this->image, 'http') ? $this->image : Storage::disk('public')->url($this->image);
    }

    public function seatsLeft(): ?int
    {
        return $this->seat_count ? max(0, $this->seat_count - $this->enrollments()->count()) : null;
    }

    public function isEnrollmentOpen(): bool
    {
        $deadline = $this->last_enrollment_date ?? $this->start_date;

        return $this->published && $this->allow_self_enrollment
            && now()->startOfDay()->lte($deadline)
            && ($this->seatsLeft() === null || $this->seatsLeft() > 0);
    }

    public function isInstructor(?User $user): bool
    {
        return $user && $this->instructors()->whereKey($user->id)->exists();
    }

    public function hasStudent(?User $user): bool
    {
        return $user && $this->enrollments()->where('user_id', $user->id)->exists();
    }
}
