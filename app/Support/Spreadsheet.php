<?php

namespace App\Support;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Minimal .xlsx builder. Cell values are written as typed values (never formulas), so text that
 * starts with "=" from user input cannot turn into a spreadsheet formula.
 */
class Spreadsheet
{
    /**
     * @param  array<string, array{headers: array<int, string>, rows: iterable<array<int, mixed>>, widths?: array<int, float>}>  $sheets
     */
    public static function download(string $filename, array $sheets): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $writer = new Writer;
        $writer->openToFile($path);

        $header = (new Style)->withFontBold(true)->withBackgroundColor('EEF2FF');
        $first = true;
        foreach ($sheets as $name => $sheet) {
            $current = $first ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $first = false;
            $current->setName(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $name), 0, 31));

            foreach ($sheet['widths'] ?? [] as $i => $width) {
                $current->setColumnWidth($width, $i + 1);
            }

            // Headers can contain course titles: always plain text, never a formula.
            $writer->addRow(new Row(array_map(fn ($h) => new StringCell((string) $h, $header), array_values($sheet['headers']))));
            foreach ($sheet['rows'] as $row) {
                $writer->addRow(new Row(array_map(self::cell(...), array_values($row))));
            }
        }

        $writer->close();

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    protected static function cell(mixed $value): Cell
    {
        $value = match (true) {
            $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i'),
            $value instanceof \BackedEnum => method_exists($value, 'label') ? $value->label() : $value->value,
            is_bool($value) => $value ? __('Yes') : __('No'),
            is_float($value) => round($value, 2),
            default => $value,
        };

        return match (true) {
            is_int($value), is_float($value) => new NumericCell($value, null),
            $value === null => new EmptyCell(null, null),
            // Always a string cell: OpenSpout would otherwise turn "=..." into a formula.
            default => new StringCell((string) $value, null),
        };
    }
}
