<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace gradeimport_spreadsheet;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\IReader;
use PhpOffice\PhpSpreadsheet\RichText\RichText;

/**
 * Reads the first sheet of an .xlsx or .ods file into rows the core CSV grade import understands.
 *
 * @package    gradeimport_spreadsheet
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reader {
    /** @var int Most rows read from a sheet (header included). */
    public const MAX_ROWS = 20000;
    /** @var int Most columns read from a sheet. */
    public const MAX_COLUMNS = 300;

    /**
     * Load a spreadsheet file into the core CSV grade import loader.
     *
     * @param \gradeimport_csv_load_data $loader Core loader; its preview, headers and iid are then ready.
     * @param string $path Path of the uploaded file.
     * @param int $previewrows Rows to preview.
     */
    public static function load(\gradeimport_csv_load_data $loader, string $path, int $previewrows): void {
        $loader->load_csv_content(self::rows_to_csv(self::read_rows($path)), 'UTF-8', 'comma', $previewrows);
    }

    /**
     * Read the first sheet as rows of strings, cut or padded to the header's width, without empty rows.
     *
     * @param string $path Path of an .xlsx or .ods file.
     * @return string[][]
     * @throws \moodle_exception When the file is not a spreadsheet, is empty or is too large.
     */
    public static function read_rows(string $path): array {
        $reader = self::get_reader($path);
        $reader->setReadDataOnly(true);
        $reader->setReadEmptyCells(false);
        try {
            $names = $reader->listWorksheetNames($path);
            if ($names) {
                $reader->setLoadSheetsOnly([reset($names)]);
            }
            $spreadsheet = $reader->load($path);
        } catch (\Throwable $e) {
            throw new \moodle_exception('notaspreadsheet', 'gradeimport_spreadsheet', '', null, $e->getMessage());
        }
        $sheet = $spreadsheet->getSheet(0);

        $maxrow = $sheet->getHighestDataRow();
        $maxcol = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        if ($maxrow > self::MAX_ROWS || $maxcol > self::MAX_COLUMNS) {
            throw new \moodle_exception('toomanycells', 'gradeimport_spreadsheet', '', (object) [
                'rows' => $maxrow, 'columns' => $maxcol, 'maxrows' => self::MAX_ROWS, 'maxcolumns' => self::MAX_COLUMNS,
            ]);
        }

        $rows = [];
        $width = 0;
        for ($r = 1; $r <= $maxrow; $r++) {
            $row = [];
            for ($c = 1; $c <= $maxcol; $c++) {
                $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($c) . $r);
                $row[] = self::cell_text($cell);
            }
            if (implode('', $row) === '') {
                continue;
            }
            if (!$rows) {
                // The header decides how many columns count: drop empty ones after its last name.
                while ($row && end($row) === '') {
                    array_pop($row);
                }
                $width = count($row);
            }
            $rows[] = array_pad(array_slice($row, 0, $width), $width, '');
        }
        $spreadsheet->disconnectWorksheets();

        if (!$rows) {
            throw new \moodle_exception('emptysheet', 'gradeimport_spreadsheet');
        }
        return $rows;
    }

    /**
     * Turn rows into comma separated text for csv_import_reader.
     *
     * @param string[][] $rows
     * @return string
     */
    public static function rows_to_csv(array $rows): string {
        $fh = fopen('php://temp', 'w+');
        foreach ($rows as $row) {
            fputcsv($fh, $row, ',', '"', '');
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);
        return $csv;
    }

    /**
     * Pick the reader for the file by its content, not its name.
     *
     * @param string $path
     * @return IReader
     */
    private static function get_reader(string $path): IReader {
        $start = (string) @file_get_contents($path, false, null, 0, 4);
        if ($start === "PK\x03\x04") {
            foreach ([new \PhpOffice\PhpSpreadsheet\Reader\Xlsx(), new \PhpOffice\PhpSpreadsheet\Reader\Ods()] as $reader) {
                try {
                    if ($reader->canRead($path)) {
                        return $reader;
                    }
                } catch (\Throwable $e) {
                    continue;
                }
            }
        }
        throw new \moodle_exception('notaspreadsheet', 'gradeimport_spreadsheet');
    }

    /**
     * A cell as text: numbers without the locale's decimal comma, formulas as their last value.
     *
     * @param Cell $cell
     * @return string
     */
    private static function cell_text(Cell $cell): string {
        $value = $cell->getValue();
        if ($cell->isFormula()) {
            $value = $cell->getOldCalculatedValue();
            if ($value === null) {
                try {
                    $value = $cell->getCalculatedValue();
                } catch (\Throwable $e) {
                    $value = '';
                }
            }
        }
        if ($value instanceof RichText) {
            return $value->getPlainText();
        }
        if (is_float($value)) {
            if ($value == floor($value) && abs($value) < 1e15) {
                return sprintf('%d', $value);
            }
            return rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');
        }
        if (is_bool($value) || $value === null) {
            return '';
        }
        return (string) $value;
    }
}
