<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * A SCORM (1.2 or 2004) or H5P package attached to a lesson. Its files are unpacked on the private
 * "local" disk under packages/{uuid} and served only through the lesson (see Learn\PackageController).
 */
class ContentPackage extends Model
{
    public const SCORM_12 = 'scorm12';

    public const SCORM_2004 = 'scorm2004';

    public const H5P = 'h5p';

    protected $fillable = [
        'lesson_id', 'uuid', 'type', 'version', 'title', 'entry', 'original_name', 'size', 'file_count', 'auto_complete', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return ['auto_complete' => 'boolean', 'size' => 'integer', 'file_count' => 'integer'];
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $package) => Storage::disk('local')->deleteDirectory($package->directory()));
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(PackageAttempt::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function directory(): string
    {
        return 'packages/'.$this->uuid;
    }

    public function isScorm(): bool
    {
        return in_array($this->type, [self::SCORM_12, self::SCORM_2004], true);
    }

    public function isH5p(): bool
    {
        return $this->type === self::H5P;
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::SCORM_12 => 'SCORM 1.2',
            self::SCORM_2004 => 'SCORM 2004',
            self::H5P => 'H5P',
            default => strtoupper($this->type),
        };
    }

    /** URL of a file inside the package, served through the lesson so access follows the lesson's rules. */
    public function fileUrl(string $path = ''): string
    {
        $lesson = $this->lesson;

        return route('lessons.package.file', [$lesson->course, $lesson, 'path' => $path === '' ? '-' : $path]);
    }

    /** Folder URL without a trailing slash (H5P reads h5p.json, content/ and the libraries from here). */
    public function baseUrl(): string
    {
        return substr($this->fileUrl('-'), 0, -2);
    }

    public function launchUrl(): string
    {
        return $this->fileUrl($this->entry ?? '');
    }
}
