<?php

namespace App\Models;

use App\Enums\Role;
use App\Services\LifecycleMailer;
use App\Support\MailSettings;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = ['name', 'username', 'email', 'password', 'headline', 'bio', 'avatar', 'locale', 'is_active', 'email_opt_out', 'show_on_leaderboard'];

    protected $hidden = ['password', 'remember_token', 'calendar_token'];

    protected $attributes = ['is_active' => true, 'show_on_leaderboard' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'email_opt_out' => 'boolean',
            'show_on_leaderboard' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (blank($user->username)) {
                $user->username = static::uniqueUsername($user->name ?: Str::before($user->email, '@'));
            }
        });
    }

    /**
     * Verification is enforced only while it is switched on in the panel and emails can
     * actually be sent, so a broken mail setup never locks learners out.
     */
    public static function verificationRequired(): bool
    {
        return (bool) setting('require_email_verification') && MailSettings::configured();
    }

    /** Admins always count as verified, so a mail problem can never lock the panel. */
    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null || ! static::verificationRequired() || $this->isAdmin();
    }

    /** Uses the editable "Email verification" template instead of Laravel's built-in notification. */
    public function sendEmailVerificationNotification(): void
    {
        if ($this->hasVerifiedEmail()) {
            return;
        }
        $user = $this;
        defer(fn () => app(LifecycleMailer::class)->verifyEmail($user));
    }

    public static function uniqueUsername(string $base): string
    {
        $slug = Str::slug($base, '') ?: 'user';
        $candidate = $slug;
        $i = 1;
        while (static::where('username', $candidate)->exists()) {
            $candidate = $slug.$i++;
        }

        return $candidate;
    }

    /** Secret token of the personal calendar feed, created on first use. */
    public function calendarToken(): string
    {
        if (! $this->calendar_token) {
            $this->resetCalendarToken();
        }

        return $this->calendar_token;
    }

    /** Issues a new feed token, so the previous feed link stops working. */
    public function resetCalendarToken(): void
    {
        $this->forceFill(['calendar_token' => Str::random(48)])->save();
    }

    public function getRouteKeyName(): string
    {
        return 'username';
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar ? Storage::disk('public')->url($this->avatar) : null;
    }

    /* ---------------------------------------------------------------- roles */

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::Admin->value);
    }

    public function isModerator(): bool
    {
        return $this->hasAnyRole([Role::Admin->value, Role::Moderator->value]);
    }

    public function isInstructor(): bool
    {
        return $this->hasAnyRole([Role::Admin->value, Role::Moderator->value, Role::Instructor->value]);
    }

    public function isEvaluator(): bool
    {
        return $this->hasAnyRole([Role::Admin->value, Role::Moderator->value, Role::Evaluator->value]);
    }

    /** Has access to the Studio area at all. */
    public function isStaff(): bool
    {
        return $this->hasAnyRole([Role::Admin->value, Role::Moderator->value, Role::Instructor->value, Role::Evaluator->value]);
    }

    /* ------------------------------------------------------------ relations */

    public function signupAnswers(): HasMany
    {
        return $this->hasMany(SignupAnswer::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function enrolledCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'enrollments')->withPivot(['progress', 'completed_at', 'current_lesson_id'])->withTimestamps();
    }

    public function instructedCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_instructor');
    }

    public function batchEnrollments(): HasMany
    {
        return $this->hasMany(BatchEnrollment::class);
    }

    public function batches(): BelongsToMany
    {
        return $this->belongsToMany(Batch::class, 'batch_enrollments')->withTimestamps();
    }

    public function instructedBatches(): BelongsToMany
    {
        return $this->belongsToMany(Batch::class, 'batch_instructor');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function badgeAssignments(): HasMany
    {
        return $this->hasMany(BadgeAssignment::class);
    }

    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    public function quizSubmissions(): HasMany
    {
        return $this->hasMany(QuizSubmission::class);
    }

    public function evaluatorSchedules(): HasMany
    {
        return $this->hasMany(EvaluatorSchedule::class);
    }

    public function evaluatorUnavailabilities(): HasMany
    {
        return $this->hasMany(EvaluatorUnavailability::class);
    }

    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(Program::class, 'program_members')->withTimestamps();
    }

    public function enrollmentFor(Course $course): ?Enrollment
    {
        return $this->enrollments()->where('course_id', $course->id)->first();
    }

    public function isEnrolledIn(Course $course): bool
    {
        return $this->enrollments()->where('course_id', $course->id)->exists();
    }
}
