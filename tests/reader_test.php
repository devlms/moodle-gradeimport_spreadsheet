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

use PhpOffice\PhpSpreadsheet\Spreadsheet;

#[\PHPUnit\Framework\Attributes\CoversClass(\gradeimport_spreadsheet\reader::class)]
/**
 * Tests for the spreadsheet reader.
 *
 * @package    gradeimport_spreadsheet
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \gradeimport_spreadsheet\reader
 */
final class reader_test extends \advanced_testcase {
    /**
     * Write rows to a temporary spreadsheet file.
     *
     * @param array $rows Rows of cell values (strings starting with = are formulas).
     * @param string $type Xlsx or Ods.
     * @return string Path of the file.
     */
    private function make_file(array $rows, string $type = 'Xlsx'): string {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        foreach ($rows as $r => $row) {
            foreach ($row as $c => $value) {
                if ($value === null) {
                    continue;
                }
                $coord = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c + 1) . ($r + 1);
                $sheet->setCellValue($coord, $value);
            }
        }
        $path = make_request_directory() . '/grades.' . strtolower($type);
        $class = '\\PhpOffice\\PhpSpreadsheet\\Writer\\' . $type;
        $writer = new $class($spreadsheet);
        $writer->save($path);
        return $path;
    }

    public function test_reads_xlsx_numbers_and_text(): void {
        $path = $this->make_file([
            ['Email address', 'Essay', 'Feedback'],
            ['s1@example.com', 15.5, 'Good'],
            ['s2@example.com', 18, 'سارة: ممتاز'],
        ]);
        $rows = reader::read_rows($path);
        $this->assertSame([
            ['Email address', 'Essay', 'Feedback'],
            ['s1@example.com', '15.5', 'Good'],
            ['s2@example.com', '18', 'سارة: ممتاز'],
        ], $rows);
    }

    public function test_reads_ods(): void {
        $path = $this->make_file([
            ['Email address', 'Essay'],
            ['s1@example.com', 12.25],
        ], 'Ods');
        $this->assertSame([
            ['Email address', 'Essay'],
            ['s1@example.com', '12.25'],
        ], reader::read_rows($path));
    }

    public function test_formula_gives_its_value(): void {
        $path = $this->make_file([
            ['Email address', 'Part 1', 'Part 2', 'Total'],
            ['s1@example.com', 6, 7.5, '=B2+C2'],
        ]);
        $rows = reader::read_rows($path);
        $this->assertSame('13.5', $rows[1][3]);
    }

    public function test_skips_empty_rows_and_fits_rows_to_the_header(): void {
        $path = $this->make_file([
            ['Email address', 'Essay'],
            [],
            ['s1@example.com', 10, null, 'stray note'],
            ['s2@example.com'],
        ]);
        $this->assertSame([
            ['Email address', 'Essay'],
            ['s1@example.com', '10'],
            ['s2@example.com', ''],
        ], reader::read_rows($path));
    }

    public function test_refuses_a_file_that_is_not_a_spreadsheet(): void {
        $path = make_request_directory() . '/grades.xlsx';
        file_put_contents($path, "email,grade\na@example.com,5\n");
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('notaspreadsheet', 'gradeimport_spreadsheet'));
        reader::read_rows($path);
    }

    public function test_refuses_an_empty_sheet(): void {
        $path = $this->make_file([]);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('emptysheet', 'gradeimport_spreadsheet'));
        reader::read_rows($path);
    }

    public function test_csv_keeps_commas_quotes_and_line_breaks(): void {
        global $CFG;
        require_once($CFG->libdir . '/csvlib.class.php');
        require_once($CFG->dirroot . '/grade/import/csv/classes/load_data.php');
        $this->resetAfterTest();

        $rows = [
            ['Email address', 'Essay', 'Feedback'],
            ['s1@example.com', '15.5', "Clear, well argued.\nSee \"part 2\"."],
        ];
        $loader = new \gradeimport_csv_load_data();
        $loader->load_csv_content(reader::rows_to_csv($rows), 'UTF-8', 'comma', 10);
        $this->assertEmpty($loader->get_error());
        $this->assertSame($rows[0], $loader->get_headers());
        $this->assertSame([$rows[1]], $loader->get_previewdata());
    }
}
