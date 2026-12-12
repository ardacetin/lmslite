<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

/**
 * Turns pasted text or a spreadsheet into "name + email" rows and checks each one.
 *
 * Columns are recognised by content, not position: the cell holding an email address is the
 * email, the other non-empty cells (e.g. "Ad", "Soyad") are joined into the name. So the
 * template order, "email, name" or "first, last, email" all work, and header rows are skipped.
 */
class UserImport
{
    public const MAX_ROWS = 1000;

    public const STATUS_NEW = 'new';

    public const STATUS_EXISTS = 'exists';

    public const STATUS_DUPLICATE = 'duplicate';

    public const STATUS_INVALID = 'invalid';

    /** @return array<int, array<int, string>> */
    public function rowsFromText(string $text): array
    {
        $rows = [];
        foreach (preg_split('/\R/u', $text) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $delimiter = str_contains($line, "\t") ? "\t" : (str_contains($line, ';') ? ';' : (str_contains($line, ',') ? ',' : null));
            $rows[] = $delimiter ? str_getcsv($line, $delimiter, '"', '') : $this->splitPlain($line);
        }

        return $rows;
    }

    /** @return array<int, array<int, string>> */
    public function rowsFromFile(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $reader = $extension === 'csv' ? new CsvReader($this->csvOptions($file->getRealPath())) : new XlsxReader;
        $reader->open($file->getRealPath());

        $rows = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = array_map(fn ($value) => $this->cellText($value), $row->toArray());
                    if (count($rows) > self::MAX_ROWS + 1) {
                        break 2;
                    }
                }
                break; // Only the first sheet holds users.
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array<int, array{name: string, email: string, status: string, message: ?string}>
     */
    public function check(array $rows): array
    {
        $parsed = [];
        foreach ($rows as $cells) {
            $entry = $this->entry($cells, $parsed === []);
            if ($entry !== null) {
                $parsed[] = $entry;
            }
        }

        $existing = User::query()->whereIn('email', array_filter(array_column($parsed, 'email')))->pluck('email')
            ->map(fn ($e) => mb_strtolower($e))->flip();
        $seen = [];

        foreach ($parsed as &$row) {
            $key = mb_strtolower($row['email']);
            [$row['status'], $row['message']] = match (true) {
                $row['email'] === '' || filter_var($row['email'], FILTER_VALIDATE_EMAIL) === false => [self::STATUS_INVALID, __('Invalid email address')],
                $row['name'] === '' => [self::STATUS_INVALID, __('Full name is missing')],
                mb_strlen($row['name']) > 255 || mb_strlen($row['email']) > 255 => [self::STATUS_INVALID, __('Too long')],
                isset($seen[$key]) => [self::STATUS_DUPLICATE, __('Listed more than once')],
                isset($existing[$key]) => [self::STATUS_EXISTS, __('Already registered')],
                default => [self::STATUS_NEW, null],
            };
            $seen[$key] = true;
        }

        return $parsed;
    }

    /** @return array{name: string, email: string}|null  null for blank and header rows */
    protected function entry(array $cells, bool $first): ?array
    {
        $cells = array_values(array_filter(array_map(fn ($c) => trim(preg_replace('/\s+/u', ' ', (string) $c)), $cells), fn ($c) => $c !== ''));
        if ($cells === []) {
            return null;
        }

        $email = '';
        $name = [];
        foreach ($cells as $cell) {
            $candidate = trim($cell, " <>\"'");
            if ($email === '' && str_contains($candidate, '@')) {
                $email = mb_strtolower($candidate);
            } else {
                $name[] = $cell;
            }
        }

        // A first row without any address that looks like column titles ("Ad Soyad", "E-posta").
        if ($first && $email === '' && preg_match('/e-?posta|e-?mail|mail|ad\s*soyad|full\s*name|name/iu', implode(' ', $cells))) {
            return null;
        }

        return ['name' => mb_substr(implode(' ', $name), 0, 300), 'email' => mb_substr($email, 0, 300), 'status' => '', 'message' => null];
    }

    /** "Ayşe Yılmaz ayse@example.com" → ["Ayşe Yılmaz", "ayse@example.com"] */
    protected function splitPlain(string $line): array
    {
        if (preg_match('/^(.*?)[\s<]*([^\s<>]+@[^\s<>]+)[>\s]*(.*)$/u', trim($line), $m)) {
            return [trim($m[1].' '.$m[3]), $m[2]];
        }

        return [trim($line)];
    }

    protected function cellText(mixed $value): string
    {
        return match (true) {
            $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
            is_bool($value) => $value ? '1' : '0',
            default => trim((string) $value),
        };
    }

    /** Excel in Turkish locales saves CSV with ";"; detect it from the first line. */
    protected function csvOptions(string $path): CsvOptions
    {
        $handle = fopen($path, 'r');
        $first = (string) fgets($handle);
        fclose($handle);
        $delimiter = str_contains($first, "\t") ? "\t" : (substr_count($first, ';') > substr_count($first, ',') ? ';' : ',');

        return new CsvOptions(FIELD_DELIMITER: $delimiter);
    }
}
