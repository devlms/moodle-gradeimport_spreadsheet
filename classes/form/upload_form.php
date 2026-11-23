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

namespace gradeimport_spreadsheet\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Upload form: a spreadsheet file, no encoding or separator to choose.
 *
 * @package    gradeimport_spreadsheet
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class upload_form extends \moodleform {
    /**
     * Form fields, in the same order as core's CSV import form.
     */
    public function definition() {
        global $COURSE;
        $mform = $this->_form;

        $mform->addElement('hidden', 'id', $COURSE->id);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('header', 'general', get_string('importfile', 'grades'));

        $mform->addElement('static', 'uploadhelp', '', get_string('uploadhelp', 'gradeimport_spreadsheet'));
        $mform->addHelpButton('uploadhelp', 'uploadhelp', 'gradeimport_spreadsheet');
        $mform->addElement('filepicker', 'userfile', get_string('file'), null, ['accepted_types' => ['.xlsx', '.ods']]);
        $mform->addRule('userfile', null, 'required');

        $options = [1 => get_string('yes'), 0 => get_string('no')];
        $mform->addElement('select', 'verbosescales', get_string('verbosescales', 'grades'), $options);
        $mform->addHelpButton('verbosescales', 'verbosescales', 'grades');

        $options = ['10' => 10, '20' => 20, '100' => 100, '1000' => 1000, '100000' => 100000];
        $mform->addElement('select', 'previewrows', get_string('rowpreviewnum', 'grades'), $options);
        $mform->addHelpButton('previewrows', 'rowpreviewnum', 'grades');
        $mform->setType('previewrows', PARAM_INT);

        $mform->addElement('checkbox', 'forceimport', get_string('forceimport', 'grades'));
        $mform->addHelpButton('forceimport', 'forceimport', 'grades');
        $mform->setDefault('forceimport', false);
        $mform->setType('forceimport', PARAM_BOOL);

        $mform->addElement('hidden', 'groupid', groups_get_course_group($COURSE));
        $mform->setType('groupid', PARAM_INT);
        $this->add_sticky_action_buttons(false, get_string('uploadgrades', 'grades'));
    }
}
