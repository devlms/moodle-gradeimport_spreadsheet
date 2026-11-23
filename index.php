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

/**
 * Import grades from an Excel (.xlsx) or LibreOffice (.ods) file.
 *
 * The file is read into the same temporary store as core's CSV import, so mapping,
 * checks and commit are core's own code.
 *
 * @package    gradeimport_spreadsheet
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->dirroot . '/grade/lib.php');
require_once($CFG->dirroot . '/grade/import/grade_import_form.php');
require_once($CFG->dirroot . '/grade/import/lib.php');
require_once($CFG->libdir . '/csvlib.class.php');

$id = required_param('id', PARAM_INT);
$verbosescales = optional_param('verbosescales', 1, PARAM_BOOL);
$iid = optional_param('iid', null, PARAM_INT);
$importcode = optional_param('importcode', '', PARAM_FILE);
$forceimport = optional_param('forceimport', false, PARAM_BOOL);

$url = new moodle_url('/grade/import/spreadsheet/index.php', ['id' => $id]);
if ($verbosescales !== 1) {
    $url->param('verbosescales', $verbosescales);
}
$PAGE->set_url($url);

$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);
require_login($course);
$context = context_course::instance($id);
require_capability('moodle/grade:import', $context);
require_capability('gradeimport/spreadsheet:view', $context);

$separatemode = (groups_get_course_groupmode($COURSE) == SEPARATEGROUPS &&
        !has_capability('moodle/site:accessallgroups', $context));
$currentgroup = groups_get_course_group($course);

$actionbar = new \core_grades\output\import_action_bar($context, null, 'spreadsheet');
print_grade_page_head(
    $course->id,
    'import',
    'spreadsheet',
    get_string('pluginname', 'gradeimport_spreadsheet'),
    false,
    false,
    true,
    null,
    null,
    null,
    $actionbar
);

$renderer = $PAGE->get_renderer('gradeimport_csv');
$gradeitems = gradeimport_csv_load_data::fetch_grade_items($course->id);
$restart = new moodle_url('/grade/import/spreadsheet/index.php', ['id' => $course->id]);

if (!$iid) {
    $mform = new \gradeimport_spreadsheet\form\upload_form();
    if ($formdata = $mform->get_data()) {
        $loader = new gradeimport_csv_load_data();
        $path = $mform->save_temp_file('userfile');
        try {
            \gradeimport_spreadsheet\reader::load($loader, $path, (int) $formdata->previewrows);
            $error = $loader->get_error();
        } catch (moodle_exception $e) {
            $error = $e->getMessage();
        } finally {
            @unlink($path);
        }
        if (!empty($error)) {
            echo $renderer->errors([$error]);
            echo $OUTPUT->continue_button($restart);
            echo $OUTPUT->footer();
            die();
        }
        $iid = $loader->get_iid();
        echo $renderer->import_preview_page($loader->get_headers(), $loader->get_previewdata());
    } else {
        echo $renderer->standard_upload_file_form($course, $mform);
        echo $OUTPUT->footer();
        die();
    }
}

$csvimport = new csv_import_reader($iid, 'grade');
$header = $csvimport->get_columns();
if (empty($importcode)) {
    $importcode = get_new_importcode();
}

$mform2 = new grade_import_mapping_form(null, [
    'gradeitems' => $gradeitems,
    'header' => $header,
    'iid' => $iid,
    'id' => $id,
    'importcode' => $importcode,
    'forceimport' => $forceimport,
    'verbosescales' => $verbosescales,
]);

if ($formdata = $mform2->get_data()) {
    $gradeimport = new gradeimport_csv_load_data();
    $status = $gradeimport->prepare_import_grade_data(
        $header,
        $formdata,
        $csvimport,
        $course->id,
        $separatemode,
        $currentgroup,
        $verbosescales
    );
    if ($status) {
        grade_import_commit($course->id, $importcode);
    } else {
        $errors = $gradeimport->get_gradebookerrors();
        $errors[] = get_string('importfailed', 'grades');
        echo $renderer->errors($errors);
        echo $OUTPUT->continue_button($restart);
    }
    echo $OUTPUT->footer();
} else {
    $mform2->display();
    echo $OUTPUT->footer();
}
