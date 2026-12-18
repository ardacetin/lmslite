<?php

namespace App\Models;

use App\Models\Concerns\HasReleaseRule;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Chapter extends Model
{
    use HasFactory, HasReleaseRule;

    protected $fillable = ['course_id', 'title', 'position', 'release_at', 'release_after_days'];

    protected function casts(): array
    {
        return ['release_at' => 'datetime', 'release_after_days' => 'integer'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    protected static function booted(): void
    {
        // Lessons go with a cascading foreign key, which skips model events: remove their package files here.
        static::deleting(fn (self $model) => ContentPackage::query()->whereIn('lesson_id', $model->lessons()->select('id'))->get()->each->delete());
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('position')->orderBy('id');
    }
}
