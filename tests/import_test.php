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
 * End to end: a spreadsheet file becomes grades in the gradebook.
 *
 * @package    gradeimport_spreadsheet
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \gradeimport_spreadsheet\reader::load
 */
final class import_test extends \advanced_testcase {
    public function test_grades_from_xlsx_reach_the_gradebook(): void {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        require_once($CFG->libdir . '/csvlib.class.php');
        require_once($CFG->dirroot . '/grade/lib.php');
        require_once($CFG->dirroot . '/grade/import/lib.php');
        require_once($CFG->dirroot . '/grade/import/csv/classes/load_data.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $s1 = $this->getDataGenerator()->create_and_enrol($course, 'student', ['email' => 's1@example.com']);
        $s2 = $this->getDataGenerator()->create_and_enrol($course, 'student', ['email' => 's2@example.com']);
        $item = new \grade_item(['courseid' => $course->id, 'itemtype' => 'manual', 'itemname' => 'Essay',
            'gradetype' => GRADE_TYPE_VALUE, 'grademax' => 20], false);
        $item->insert();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['Email address', 'Essay', 'Feedback'],
            ['s1@example.com', 15.5, 'Good work'],
            ['s2@example.com', 18, 'Excellent'],
        ]);
        $path = make_request_directory() . '/grades.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($path);

        $loader = new \gradeimport_csv_load_data();
        reader::load($loader, $path, 10);
        $this->assertEmpty($loader->get_error());

        $importcode = get_new_importcode();
        $formdata = (object) [
            'mapfrom' => 0,
            'mapto' => 'useremail',
            'mapping_0' => 0,
            'mapping_1' => $item->id,
            'mapping_2' => 'feedback_' . $item->id,
            'map' => 1,
            'id' => $course->id,
            'iid' => $loader->get_iid(),
            'importcode' => $importcode,
            'forceimport' => false,
        ];
        $csvimport = new \csv_import_reader($loader->get_iid(), 'grade');
        $ok = $loader->prepare_import_grade_data($csvimport->get_columns(), $formdata, $csvimport, $course->id, false, 0, 0);
        $this->assertTrue($ok, implode(' ', (array) $loader->get_gradebookerrors()));
        ob_start();
        grade_import_commit($course->id, $importcode, true, false);
        ob_end_clean();

        $grade = \grade_grade::fetch(['itemid' => $item->id, 'userid' => $s1->id]);
        $this->assertEquals(15.5, (float) $grade->finalgrade);
        $this->assertSame('Good work', $grade->feedback);
        $grade = \grade_grade::fetch(['itemid' => $item->id, 'userid' => $s2->id]);
        $this->assertEquals(18, (float) $grade->finalgrade);
    }
}
