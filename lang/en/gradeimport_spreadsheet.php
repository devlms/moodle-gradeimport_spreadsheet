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
 * Strings for gradeimport_spreadsheet.
 *
 * @package    gradeimport_spreadsheet
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['emptysheet'] = 'The first sheet of this file is empty. Put the header row and the grades on the first sheet.';
$string['notaspreadsheet'] = 'This file could not be read as an Excel (.xlsx) or LibreOffice (.ods) spreadsheet. Save it again in one of these formats and upload it.';
$string['pluginname'] = 'Spreadsheet file (Excel, LibreOffice)';
$string['privacy:metadata'] = 'The spreadsheet grade import plugin does not store any personal data.';
$string['spreadsheet:view'] = 'Import grades from a spreadsheet file';
$string['toomanycells'] = 'The first sheet has {$a->rows} rows and {$a->columns} columns. This import reads at most {$a->maxrows} rows and {$a->maxcolumns} columns.';
$string['uploadhelp'] = 'Upload an Excel (.xlsx) or LibreOffice (.ods) file. The first sheet is read: its first row holds the column names, each next row one student. Numbers are read as numbers, so 15.5 stays 15.5 whatever the language settings of the computer that saved the file. Formulas give the value they last showed.';
$string['uploadhelp_help'] = 'Old Excel files (.xls) are not supported: open them and save as .xlsx.';
