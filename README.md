# Import grades from Excel or LibreOffice files (gradeimport_spreadsheet)

Upload the grade sheet you already keep, as an Excel (.xlsx) or LibreOffice (.ods) file, straight into the Moodle gradebook. No saving as CSV first, no encoding or separator to pick.

![The import page: drop an Excel or LibreOffice file and preview the rows.](docs/screenshots/import.png)

## Why

Moodle imports grades from CSV, but CSV is where grade imports go wrong:

- Excel in French, German, Spanish or Arabic settings saves "15,5" with a semicolon between columns. Moodle then reads the wrong columns or refuses the grade.
- Plain "CSV" from Excel is not UTF-8, so accented and Arabic names in feedback break.
- Formulas are lost or saved as text, depending on how the file was exported.

A spreadsheet file stores numbers as numbers. This plugin reads them as they are: 15.5 stays 15.5 whatever the language of the computer that saved the file.

## Use it

1. In the course, go to **Grades > Import** and choose **Excel or LibreOffice file**.
2. Upload the file. The first sheet is read: its first row holds the column names, each next row one student.
3. Match the columns exactly as in core's CSV import (Map from, Map to, then each grade or feedback column), and upload.

## Good to know

- Formula cells give the value they last showed in Excel or LibreOffice.
- Empty rows are skipped. Columns after the last named header column are ignored.
- Old Excel files (.xls) are not supported: open them and save as .xlsx.
- Files are recognised by their content, not their name. A CSV renamed to .xlsx is refused with a clear message.
- The first sheet may hold up to 20000 rows and 300 columns.
- Matching, grade checks and the final import are Moodle's own CSV import code, so the results are the same as a correct CSV.
- Capability `gradeimport/spreadsheet:view` (editing teachers and managers by default), plus `moodle/grade:import`.
- Nothing is stored by this plugin.

Moodle 4.5 to 5.3. Built by DevLMS: https://devlms.com
