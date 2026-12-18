<?php

namespace App\Services;

use App\Models\ContentPackage;
use App\Models\Lesson;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Unpacks an uploaded SCORM (1.2 / 2004) or H5P package and attaches it to a lesson.
 *
 * The archive is checked before anything is written: entries may not leave the package folder,
 * server-side scripts are dropped, and the number of files and the unpacked size are capped.
 */
class PackageImporter
{
    public const MAX_FILES = 10000;

    public const MAX_UNPACKED_BYTES = 1024 * 1024 * 1024; // 1 GB

    /** Never written to disk: nothing in a package may run on the server or change how it is served. */
    protected const BLOCKED_EXTENSIONS = ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht', 'phps', 'cgi', 'pl', 'py', 'sh', 'asp', 'aspx', 'jsp'];

    protected const BLOCKED_NAMES = ['.htaccess', '.htpasswd', '.user.ini', 'web.config'];

    public function import(UploadedFile $file, Lesson $lesson, ?User $user, bool $autoComplete = true): ContentPackage
    {
        $field = 'package';
        $zip = new ZipArchive;
        if ($zip->open($file->getRealPath()) !== true) {
            throw ValidationException::withMessages([$field => __('The file is not a valid ZIP or H5P package.')]);
        }

        try {
            $entries = $this->entries($zip, $field);
            [$type, $prefix] = $this->detect($entries, $field);

            $meta = $type === ContentPackage::H5P
                ? $this->h5pMeta($zip, $prefix, $entries, $field)
                : $this->scormMeta($zip, $prefix, $entries, $field);

            $uuid = (string) Str::uuid();
            $dir = 'packages/'.$uuid;
            [$size, $count] = $this->extract($zip, $entries, $prefix, $dir);
        } finally {
            $zip->close();
        }

        return DB::transaction(function () use ($lesson, $user, $autoComplete, $file, $uuid, $type, $meta, $size, $count) {
            // Replacing a package starts every learner over: the old results belong to other content.
            $lesson->package?->delete();

            return $lesson->package()->create([
                'uuid' => $uuid,
                'type' => $meta['type'] ?? $type,
                'version' => $meta['version'] ?? null,
                'title' => Str::limit((string) ($meta['title'] ?? ''), 250, '') ?: null,
                'entry' => $meta['entry'] ?? null,
                'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                'size' => $size,
                'file_count' => $count,
                'auto_complete' => $autoComplete,
                'uploaded_by' => $user?->id,
            ]);
        });
    }

    /**
     * Safe entry list: index => normalised path. Directory entries are left out.
     *
     * @return array<int, string>
     */
    protected function entries(ZipArchive $zip, string $field): array
    {
        if ($zip->numFiles === 0) {
            throw ValidationException::withMessages([$field => __('The package is empty.')]);
        }
        if ($zip->numFiles > self::MAX_FILES) {
            throw ValidationException::withMessages([$field => __('The package has too many files (at most :count).', ['count' => self::MAX_FILES])]);
        }

        $entries = [];
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) {
                continue;
            }
            $name = str_replace('\\', '/', $stat['name']);
            if (str_ends_with($name, '/')) {
                continue;
            }
            // Symbolic links (Unix mode in the external attributes) could point anywhere on the server.
            if ($zip->getExternalAttributesIndex($i, $opsys, $attr) && $opsys === ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000) {
                continue;
            }
            $path = $this->normalise($name);
            if ($path === null) {
                throw ValidationException::withMessages([$field => __('The package contains a file with an unsafe path.')]);
            }
            $total += (int) $stat['size'];
            if ($total > self::MAX_UNPACKED_BYTES) {
                throw ValidationException::withMessages([$field => __('The unpacked package is larger than :size.', ['size' => '1 GB'])]);
            }
            $entries[$i] = $path;
        }

        return $entries;
    }

    /** A relative path inside the package, or null when it would leave the package folder. */
    protected function normalise(string $name): ?string
    {
        if ($name === '' || str_starts_with($name, '/') || preg_match('/^[a-zA-Z]:/', $name) || str_contains($name, "\0")) {
            return null;
        }
        $parts = [];
        foreach (explode('/', $name) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                return null;
            }
            $parts[] = $part;
        }

        return $parts ? implode('/', $parts) : null;
    }

    /**
     * Package type and the folder inside the archive that holds it ('' or 'name/' when the
     * package was zipped together with its folder).
     *
     * @param  array<int, string>  $entries
     * @return array{0: string, 1: string}
     */
    protected function detect(array $entries, string $field): array
    {
        $paths = array_flip(array_map('strtolower', $entries));
        foreach (['' => true] + $this->singleTopFolder($entries) as $prefix => $_) {
            $lower = strtolower($prefix);
            if (isset($paths[$lower.'imsmanifest.xml'])) {
                return ['scorm', $prefix];
            }
            if (isset($paths[$lower.'h5p.json'])) {
                return [ContentPackage::H5P, $prefix];
            }
        }

        throw ValidationException::withMessages([$field => __('This is not a SCORM or H5P package: imsmanifest.xml or h5p.json was not found.')]);
    }

    /** @return array<string, true> */
    protected function singleTopFolder(array $entries): array
    {
        $tops = [];
        foreach ($entries as $path) {
            $tops[str_contains($path, '/') ? Str::before($path, '/').'/' : ''] = true;
        }

        return count($tops) === 1 && ! isset($tops['']) ? $tops : [];
    }

    /** Case-insensitive lookup of an entry's index. */
    protected function find(array $entries, string $path): ?int
    {
        $target = strtolower($path);
        foreach ($entries as $index => $entry) {
            if (strtolower($entry) === $target) {
                return $index;
            }
        }

        return null;
    }

    protected function read(ZipArchive $zip, array $entries, string $path, int $max = 5 * 1024 * 1024): ?string
    {
        $index = $this->find($entries, $path);
        if ($index === null) {
            return null;
        }
        $stat = $zip->statIndex($index);
        if (! $stat || $stat['size'] > $max) {
            return null;
        }
        $content = $zip->getFromIndex($index);

        return $content === false ? null : $content;
    }

    protected function h5pMeta(ZipArchive $zip, string $prefix, array $entries, string $field): array
    {
        $json = json_decode((string) $this->read($zip, $entries, $prefix.'h5p.json'), true);
        if (! is_array($json) || empty($json['mainLibrary'])) {
            throw ValidationException::withMessages([$field => __('h5p.json in the package could not be read.')]);
        }
        if ($this->find($entries, $prefix.'content/content.json') === null) {
            throw ValidationException::withMessages([$field => __('The H5P package has no content (content/content.json is missing).')]);
        }
        $main = collect($json['preloadedDependencies'] ?? [])->firstWhere('machineName', $json['mainLibrary']);
        if ($main && $this->find($entries, $prefix.$json['mainLibrary'].'-'.$main['majorVersion'].'.'.$main['minorVersion'].'/library.json') === null) {
            throw ValidationException::withMessages([$field => __('The H5P package does not include its libraries. Download it again with "Download" (reuse) turned on.')]);
        }

        return ['type' => ContentPackage::H5P, 'title' => $json['title'] ?? null, 'version' => $json['mainLibrary']];
    }

    protected function scormMeta(ZipArchive $zip, string $prefix, array $entries, string $field): array
    {
        $xml = $this->read($zip, $entries, $prefix.'imsmanifest.xml');
        $doc = new DOMDocument;
        // LIBXML_NONET: never fetch external resources; entities are not substituted (no LIBXML_NOENT).
        if (! $xml || ! @$doc->loadXML($xml, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR)) {
            throw ValidationException::withMessages([$field => __('imsmanifest.xml in the package could not be read.')]);
        }
        $xpath = new DOMXPath($doc);
        $local = fn (string $name) => "*[local-name()='{$name}']";

        $schemaVersion = trim((string) $xpath->evaluate("string(//{$local('metadata')}/{$local('schemaversion')})"));
        $is2004 = str_contains($schemaVersion, '2004') || str_contains($schemaVersion, 'CAM 1.3')
            || str_contains($doc->documentElement?->getAttribute('xmlns:adlcp') ?? '', 'adlcp_v1p3');
        foreach ($doc->documentElement?->attributes ?? [] as $attribute) {
            if (str_contains((string) $attribute->value, 'adlcp_v1p3') || str_contains((string) $attribute->value, 'adlcp_rootv1p3')) {
                $is2004 = true;
            }
        }

        // Default organization, else the first; then its first item that points at a resource.
        $organizations = $xpath->query("//{$local('organizations')}")->item(0);
        $default = $organizations instanceof DOMElement ? $organizations->getAttribute('default') : '';
        $org = null;
        foreach ($xpath->query("//{$local('organizations')}/{$local('organization')}") as $candidate) {
            $org ??= $candidate;
            if ($default !== '' && $candidate->getAttribute('identifier') === $default) {
                $org = $candidate;
                break;
            }
        }
        $item = $org ? $xpath->query(".//{$local('item')}[@identifierref]", $org)->item(0) : null;
        $resource = null;
        if ($item instanceof DOMElement) {
            foreach ($xpath->query("//{$local('resources')}/{$local('resource')}") as $candidate) {
                if ($candidate->getAttribute('identifier') === $item->getAttribute('identifierref')) {
                    $resource = $candidate;
                    break;
                }
            }
        }
        // Packages without an organization: the first resource with a launch file.
        $resource ??= $xpath->query("//{$local('resources')}/{$local('resource')}[@href]")->item(0);
        if (! $resource instanceof DOMElement || $resource->getAttribute('href') === '') {
            throw ValidationException::withMessages([$field => __('The SCORM package has no launch page in imsmanifest.xml.')]);
        }

        $base = '';
        foreach ([$resource->parentNode, $resource] as $node) {
            if ($node instanceof DOMElement && $node->hasAttribute('xml:base')) {
                $base .= rtrim($node->getAttribute('xml:base'), '/').'/';
            }
        }
        $href = $base.$resource->getAttribute('href');
        $query = '';
        if (str_contains($href, '?')) {
            [$href, $query] = explode('?', $href, 2);
        }
        if ($item instanceof DOMElement && ($parameters = $item->getAttribute('parameters')) !== '') {
            $query = trim($query.'&'.ltrim($parameters, '?&'), '&');
        }
        $entry = $this->normalise(rawurldecode($href));
        if ($entry === null || $this->find($entries, $prefix.$entry) === null) {
            throw ValidationException::withMessages([$field => __('The launch page named in imsmanifest.xml (:file) is not in the package.', ['file' => Str::limit($href, 80)])]);
        }

        $title = trim((string) $xpath->evaluate("string(//{$local('organization')}/{$local('title')})"))
            ?: trim((string) ($item instanceof DOMElement ? $xpath->evaluate("string({$local('title')})", $item) : ''));

        return [
            'type' => $is2004 ? ContentPackage::SCORM_2004 : ContentPackage::SCORM_12,
            'version' => $schemaVersion ?: ($is2004 ? '2004' : '1.2'),
            'title' => $title,
            'entry' => $entry.($query !== '' ? '?'.$query : ''),
        ];
    }

    /**
     * Writes the entries (without the shared top folder) to the package folder.
     *
     * @return array{0: int, 1: int} unpacked bytes and file count
     */
    protected function extract(ZipArchive $zip, array $entries, string $prefix, string $dir): array
    {
        $disk = Storage::disk('local');
        $size = 0;
        $count = 0;

        try {
            foreach ($entries as $index => $path) {
                if ($prefix !== '' && ! str_starts_with(strtolower($path), strtolower($prefix))) {
                    continue;
                }
                $relative = substr($path, strlen($prefix));
                $basename = strtolower(basename($relative));
                if ($relative === '' || in_array($basename, self::BLOCKED_NAMES, true)
                    || in_array(strtolower(pathinfo($basename, PATHINFO_EXTENSION)), self::BLOCKED_EXTENSIONS, true)) {
                    continue;
                }

                $stream = $zip->getStream($zip->getNameIndex($index));
                if ($stream === false) {
                    continue;
                }
                // Count what is actually written: the sizes in the archive's directory can lie.
                $limited = fopen('php://temp', 'w+b');
                $written = stream_copy_to_stream($stream, $limited, self::MAX_UNPACKED_BYTES - $size + 1);
                fclose($stream);
                $size += (int) $written;
                if ($size > self::MAX_UNPACKED_BYTES) {
                    fclose($limited);
                    throw ValidationException::withMessages(['package' => __('The unpacked package is larger than :size.', ['size' => '1 GB'])]);
                }
                rewind($limited);
                $disk->writeStream($dir.'/'.$relative, $limited);
                fclose($limited);
                $count++;
            }
        } catch (\Throwable $e) {
            $disk->deleteDirectory($dir);
            throw $e;
        }

        return [$size, $count];
    }
}
