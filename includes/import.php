<?php
/**
 * OpenFrame - Data import (CSV, XLSX, DOCX)
 * ------------------------------------------
 * Dependency-free readers (zip + simplexml only). Offline, no Composer.
 *
 *   $rows    = of_import_read($path, 'xlsx');     // array of arrays
 *   $mapped  = of_import_map($rows, $columns);    // header -> records
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * Supported import formats (file extensions).
 *
 * @return array<string>
 */
function of_import_formats()
{
    return array('csv', 'xlsx', 'docx');
}

/**
 * Read a tabular file into rows. The first row is usually the header row.
 *
 * @param string      $path absolute file path
 * @param string|null $ext  file extension (detected from the path when null)
 * @return array<int,array<int,string>>
 */
function of_import_read($path, $ext = null)
{
    $ext = strtolower($ext !== null ? $ext : pathinfo($path, PATHINFO_EXTENSION));

    switch ($ext) {
        case 'xlsx':
            return of_import_xlsx($path);
        case 'docx':
            return of_import_docx($path);
        case 'csv':
        case 'txt':
        default:
            return of_import_csv($path);
    }
}

/* ==================================================================
 * CSV
 * ================================================================== */

/**
 * CSV rows (auto-detects the delimiter, handles a UTF-8 BOM).
 *
 * @param string $path
 * @return array<int,array<int,string>>
 */
function of_import_csv($path)
{
    $content = file_get_contents($path);
    if ($content === false) {
        throw new RuntimeException('Cannot read the CSV file.');
    }

    // Strip a UTF-8 BOM and normalise line endings.
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
    $content = str_replace(array("\r\n", "\r"), "\n", $content);

    $firstLine = strtok($content, "\n");
    $delimiter = ',';
    $best = 0;
    foreach (array(',', ';', "\t", '|') as $candidate) {
        $n = substr_count((string) $firstLine, $candidate);
        if ($n > $best) {
            $best = $n;
            $delimiter = $candidate;
        }
    }

    $fh = fopen('php://temp', 'r+');
    fwrite($fh, $content);
    rewind($fh);

    $rows = array();
    while (($row = fgetcsv($fh, 0, $delimiter)) !== false) {
        if ($row === array(null)) {
            continue; // empty line
        }
        $rows[] = array_map(function ($value) {
            return trim((string) $value);
        }, $row);
    }
    fclose($fh);

    return $rows;
}

/* ==================================================================
 * XLSX
 * ================================================================== */

/**
 * First worksheet of an XLSX file (shared strings, inline strings, dates).
 *
 * @param string $path
 * @return array<int,array<int,string>>
 */
function of_import_xlsx($path)
{
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        throw new RuntimeException('Cannot open the XLSX file.');
    }

    // Shared strings.
    $shared = array();
    $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($sharedXml !== false) {
        $xml = @simplexml_load_string($sharedXml, 'SimpleXMLElement', LIBXML_NONET);
        if ($xml !== false) {
            foreach ($xml->si as $si) {
                $shared[] = of_import_xlsx_text($si);
            }
        }
    }

    // Date styles: cellXfs index -> date ?
    $dateStyles = array();
    $stylesXml = $zip->getFromName('xl/styles.xml');
    if ($stylesXml !== false) {
        $xml = @simplexml_load_string($stylesXml, 'SimpleXMLElement', LIBXML_NONET);
        if ($xml !== false) {
            $customDateFormats = array();
            if (isset($xml->numFmts->numFmt)) {
                foreach ($xml->numFmts->numFmt as $fmt) {
                    $code = strtolower((string) $fmt['formatCode']);
                    // A date format has day/month/year tokens outside quotes.
                    $plain = preg_replace('/"[^"]*"/', '', $code);
                    if (preg_match('/(?:^|[^a-z])(?:d|m|y)(?:[^a-z]|$)/', $plain) && strpos($plain, '0.0') === false) {
                        $customDateFormats[(int) $fmt['numFmtId']] = true;
                    }
                }
            }
            $styleIndex = 0;
            foreach ($xml->cellXfs->xf as $xf) {
                $numFmtId = (int) $xf['numFmtId'];
                $isDate = ($numFmtId >= 14 && $numFmtId <= 22)
                    || ($numFmtId >= 45 && $numFmtId <= 47)
                    || isset($customDateFormats[$numFmtId]);
                $dateStyles[$styleIndex] = $isDate;
                $styleIndex++;
            }
        }
    }

    // First worksheet.
    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    if ($sheetXml === false) {
        // Find any worksheet.
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
                $sheetXml = $zip->getFromName($name);
                break;
            }
        }
    }
    $zip->close();

    if ($sheetXml === false) {
        throw new RuntimeException('No worksheet found in the XLSX file.');
    }

    $xml = @simplexml_load_string($sheetXml, 'SimpleXMLElement', LIBXML_NONET);
    if ($xml === false) {
        throw new RuntimeException('Invalid XLSX worksheet.');
    }

    $rows = array();
    foreach ($xml->sheetData->row as $row) {
        $line = array();
        $maxIndex = -1;
        foreach ($row->c as $cell) {
            $ref = (string) $cell['r'];
            preg_match('/([A-Z]+)/', $ref, $m);
            $index = of_import_xlsx_column_index($m[1] ?? 'A');
            $maxIndex = max($maxIndex, $index);

            $type = (string) $cell['t'];
            $style = isset($cell['s']) ? (int) $cell['s'] : 0;
            $value = '';

            if ($type === 's') {
                $value = (string) ($shared[(int) $cell->v] ?? '');
            } elseif ($type === 'inlineStr') {
                $value = of_import_xlsx_text($cell->is);
            } elseif ($type === 'str') {
                $value = (string) $cell->v;
            } elseif ($type === 'b') {
                $value = ((string) $cell->v) === '1' ? '1' : '0';
            } else {
                $raw = (string) $cell->v;
                if ($raw !== '' && is_numeric($raw) && !empty($dateStyles[$style])) {
                    $value = of_import_xlsx_date((float) $raw);
                } else {
                    $value = $raw;
                }
            }

            $line[$index] = $value;
        }

        // Fill gaps so the row indexes match the header.
        $filled = array();
        for ($i = 0; $i <= $maxIndex; $i++) {
            $filled[$i] = $line[$i] ?? '';
        }
        $rows[] = $filled;
    }

    return $rows;
}

/**
 * Text of an <si>/<is> node (concatenated runs).
 *
 * @param SimpleXMLElement|null $node
 * @return string
 */
function of_import_xlsx_text($node)
{
    if ($node === null) {
        return '';
    }
    $text = '';
    if (isset($node->t)) {
        $text .= (string) $node->t;
    }
    if (isset($node->r)) {
        foreach ($node->r as $run) {
            $text .= (string) $run->t;
        }
    }
    return $text;
}

/**
 * Column index from a letter reference: A => 0, AA => 26.
 *
 * @param string $letters
 * @return int
 */
function of_import_xlsx_column_index($letters)
{
    $index = 0;
    foreach (str_split(strtoupper($letters)) as $ch) {
        $index = $index * 26 + (ord($ch) - 64);
    }
    return $index - 1;
}

/**
 * Excel serial date to Y-m-d (or Y-m-d H:i when it has a time part).
 *
 * @param float $serial
 * @return string
 */
function of_import_xlsx_date($serial)
{
    $days = (int) floor($serial);
    $fraction = $serial - $days;
    $timestamp = mktime(0, 0, 0, 1, 1, 1900) + ($days - 1) * 86400 - 86400; // Excel's 1900 leap bug
    if ($fraction > 0.00001) {
        $timestamp += (int) round($fraction * 86400);
        return date('Y-m-d H:i', $timestamp);
    }
    return date('Y-m-d', $timestamp);
}

/* ==================================================================
 * DOCX
 * ================================================================== */

/**
 * Tables (or paragraphs) of a DOCX file. The first table is used when any
 * exists; otherwise every paragraph becomes a one-column row.
 *
 * @param string $path
 * @return array<int,array<int,string>>
 */
function of_import_docx($path)
{
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        throw new RuntimeException('Cannot open the DOCX file.');
    }
    $documentXml = $zip->getFromName('word/document.xml');
    $zip->close();

    if ($documentXml === false) {
        throw new RuntimeException('Invalid DOCX file (word/document.xml missing).');
    }

    $xml = @simplexml_load_string($documentXml, 'SimpleXMLElement', LIBXML_NONET);
    if ($xml === false) {
        throw new RuntimeException('Invalid DOCX document.');
    }
    $xml->registerXPathNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

    $tables = $xml->xpath('//w:tbl');
    if (!empty($tables)) {
        $rows = array();
        $table = $tables[0];
        foreach ($table->xpath('w:tr') as $tr) {
            $line = array();
            foreach ($tr->xpath('w:tc') as $tc) {
                $text = '';
                foreach ($tc->xpath('.//w:t') as $t) {
                    $text .= (string) $t;
                }
                $line[] = trim($text);
            }
            $rows[] = $line;
        }
        return $rows;
    }

    // No table: one column from the paragraphs.
    $rows = array();
    foreach ($xml->xpath('//w:p') as $p) {
        $text = '';
        foreach ($p->xpath('.//w:t') as $t) {
            $text .= (string) $t;
        }
        $text = trim($text);
        if ($text !== '') {
            $rows[] = array($text);
        }
    }

    return $rows;
}

/* ==================================================================
 * Header mapping
 * ================================================================== */

/**
 * Map raw rows (first row = header) onto allowed columns.
 *
 * Header matching is case-insensitive against the column name and its label.
 *
 * @param array $rows    rows from of_import_read()
 * @param array $columns array(db_column => label) or array(db_column)
 * @return array{
 *   records: array<int,array<string,string>>,
 *   mapped: array<string,string>,
 *   ignored: array<string>,
 *   skipped: int
 * }
 */
function of_import_map(array $rows, array $columns)
{
    $allowed = array();
    foreach ($columns as $key => $label) {
        $column = is_int($key) ? (string) $label : (string) $key;
        $allowed[strtolower(trim($column))] = $column;
        if (!is_int($key) && trim((string) $label) !== '') {
            $allowed[strtolower(trim((string) $label))] = $column;
        }
    }

    if (empty($rows)) {
        return array('records' => array(), 'mapped' => array(), 'ignored' => array(), 'skipped' => 0);
    }

    $header = array_shift($rows);
    $positions = array();   // sheet index => db column
    $mapped = array();      // db column => header text
    $ignored = array();

    foreach ($header as $index => $title) {
        $title = trim((string) $title);
        if ($title === '') {
            continue;
        }
        $key = strtolower($title);
        if (isset($allowed[$key])) {
            $positions[$index] = $allowed[$key];
            $mapped[$allowed[$key]] = $title;
        } else {
            $ignored[] = $title;
        }
    }

    $records = array();
    $skipped = 0;
    foreach ($rows as $row) {
        $record = array();
        $empty = true;
        foreach ($positions as $index => $column) {
            $value = isset($row[$index]) ? trim((string) $row[$index]) : '';
            if ($value !== '') {
                $empty = false;
            }
            $record[$column] = $value;
        }
        if ($empty) {
            $skipped++;
            continue;
        }
        $records[] = $record;
    }

    return array('records' => $records, 'mapped' => $mapped, 'ignored' => $ignored, 'skipped' => $skipped);
}

/**
 * Coerce a string value to something sensible for a database column type.
 *
 * @param string $value
 * @param string $columnType e.g. "int(11)", "date", "tinyint(1)"
 * @return mixed
 */
function of_import_coerce($value, $columnType = '')
{
    $value = trim((string) $value);
    $type = strtolower((string) $columnType);

    if ($value === '') {
        return (strpos($type, 'int') !== false || strpos($type, 'decimal') !== false
            || strpos($type, 'float') !== false || strpos($type, 'double') !== false
            || strpos($type, 'date') !== false || strpos($type, 'time') !== false
            || strpos($type, 'year') !== false) ? null : '';
    }

    if (strpos($type, 'tinyint(1)') !== false || strpos($type, 'boolean') !== false) {
        $lower = strtolower($value);
        if (in_array($lower, array('1', 'yes', 'true', 'on', 'y'), true)) {
            return 1;
        }
        if (in_array($lower, array('0', 'no', 'false', 'off', 'n'), true)) {
            return 0;
        }
    }

    if (strpos($type, 'int') !== false) {
        return (int) $value;
    }
    if (strpos($type, 'decimal') !== false || strpos($type, 'float') !== false || strpos($type, 'double') !== false) {
        return (float) str_replace(',', '', $value);
    }
    if (strpos($type, 'date') !== false || strpos($type, 'time') !== false) {
        $ts = strtotime($value);
        if ($ts !== false) {
            return strpos($type, 'datetime') !== false || strpos($type, 'timestamp') !== false
                ? date('Y-m-d H:i:s', $ts)
                : (strpos($type, 'time') !== false ? date('H:i:s', $ts) : date('Y-m-d', $ts));
        }
    }

    return $value;
}
