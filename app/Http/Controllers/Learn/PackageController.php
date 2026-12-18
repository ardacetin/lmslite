<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\ContentPackage;
use App\Models\Course;
use App\Models\Lesson;
use App\Services\PackageTracker;
use App\Services\ProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mime\MimeTypes;

/**
 * Serves the files of a lesson's SCORM / H5P package and records the learner's progress in it.
 * Files are read from the private disk, so a package is only reachable by people who may open the lesson.
 */
class PackageController extends Controller
{
    /** How long a successful access check covers the package's other files (a package loads many). */
    protected const ACCESS_TTL = 1800;

    protected const TYPES = [
        'js' => 'text/javascript', 'mjs' => 'text/javascript', 'css' => 'text/css', 'json' => 'application/json',
        'html' => 'text/html', 'htm' => 'text/html', 'xml' => 'application/xml', 'xsd' => 'application/xml', 'svg' => 'image/svg+xml',
        'wasm' => 'application/wasm', 'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf',
        'eot' => 'application/vnd.ms-fontobject', 'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mp3' => 'audio/mpeg', 'vtt' => 'text/vtt',
        'txt' => 'text/plain',
    ];

    public function __construct(protected ProgressService $progress, protected PackageTracker $tracker) {}

    public function file(Request $request, Course $course, Lesson $lesson, string $path)
    {
        $package = $lesson->package;
        abort_unless($package, 404);
        $this->authorizeAccess($request, $lesson, $package);

        $relative = $this->safePath($path);
        abort_if($relative === null, 404);

        $disk = Storage::disk('local');
        $file = $package->directory().'/'.$relative;
        abort_unless($disk->fileExists($file), 404);

        $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
        $type = self::TYPES[$extension] ?? (MimeTypes::getDefault()->getMimeTypes($extension)[0] ?? 'application/octet-stream');
        if (in_array($type, ['text/html', 'text/css', 'text/javascript', 'application/json', 'application/xml', 'text/plain', 'image/svg+xml', 'text/vtt'], true)) {
            $type .= '; charset=utf-8';
        }

        $response = response()->file($disk->path($file), [
            'Content-Type' => $type,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
            // Package pages may only be shown inside this site (the lesson's player).
            'Content-Security-Policy' => "frame-ancestors 'self'",
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
        $response->setAutoEtag();
        $response->isNotModified($request);

        return $response;
    }

    /** SCORM commits and H5P results. */
    public function track(Request $request, Course $course, Lesson $lesson)
    {
        $package = $lesson->package;
        abort_unless($package, 404);
        $user = $request->user();
        abort_unless($this->progress->canView($user, $lesson), 403);
        abort_if($this->progress->isLocked($user, $lesson), 403);

        $wasComplete = $lesson->isCompletedBy($user);
        $attempt = $this->tracker->attemptFor($package, $user);

        if ($package->isScorm()) {
            $data = $request->validate([
                'values' => ['present', 'array', 'max:5000'],
                'finish' => ['boolean'],
            ]);
            $attempt = $this->tracker->recordScorm($attempt, $data['values'], (bool) ($data['finish'] ?? false));
        } else {
            $data = $request->validate([
                'completed' => ['boolean'],
                'success' => ['nullable', 'boolean'],
                'raw' => ['nullable', 'numeric'],
                'max' => ['nullable', 'numeric', 'min:0'],
                'scaled' => ['nullable', 'numeric', 'between:-1,1'],
                'seconds' => ['nullable', 'integer', 'min:0'],
            ]);
            $attempt = $this->tracker->recordH5p($attempt, $data);
        }

        $complete = $lesson->isCompletedBy($user);

        return response()->json([
            'status' => $attempt->status,
            'statusLabel' => $attempt->statusLabel(),
            'score' => $attempt->score,
            'lessonCompleted' => $complete,
            'justCompleted' => $complete && ! $wasComplete,
        ]);
    }

    protected function authorizeAccess(Request $request, Lesson $lesson, ContentPackage $package): void
    {
        $key = 'package_access.'.$package->uuid;
        if ((int) $request->session()->get($key) > now()->timestamp) {
            return;
        }

        $user = $request->user();
        abort_unless($this->progress->canView($user, $lesson), $user ? 403 : 404);
        abort_if($this->progress->isLocked($user, $lesson), 403);

        $request->session()->put($key, now()->timestamp + self::ACCESS_TTL);
    }

    /** The requested file, relative to the package folder; null when it would leave the folder. */
    protected function safePath(string $path): ?string
    {
        $path = str_replace('\\', '/', rawurldecode($path));
        $parts = [];
        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..' || str_contains($part, "\0")) {
                return null;
            }
            $parts[] = $part;
        }

        return $parts ? implode('/', $parts) : null;
    }
}
