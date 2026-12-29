<?php
/**
 * OpenFrame - Data export (CSV, XLSX, DOCX, PDF)
 * ------------------------------------------------
 * Dependency-free exporters (only the bundled zip extension is used for
 * XLSX/DOCX). Everything runs offline - no Composer packages, no CDN.
 *
 *   of_export_send('xlsx', 'users', $columns, $rows, 'Users');
 *
 * $columns: array(db_column => label)  (label is a plain string)
 * $rows:    array of associative rows
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * Supported export formats.
 *
 * @return array<string>
 */
function of_export_formats()
{
    return array('csv', 'xlsx', 'docx', 'pdf');
}

/**
 * Content type + file extension for a format.
 *
 * @param string $format
 * @return array{type:string,ext:string}
 */
function of_export_meta($format)
{
    $map = array(
        'csv'  => array('type' => 'text/csv; charset=utf-8', 'ext' => 'csv'),
        'xlsx' => array('type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'ext' => 'xlsx'),
        'docx' => array('type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'ext' => 'docx'),
        'pdf'  => array('type' => 'application/pdf', 'ext' => 'pdf'),
    );
    return $map[$format] ?? $map['csv'];
}

/**
 * Send an export as a download and stop.
 *
 * @param string $format   csv|xlsx|docx|pdf
 * @param string $basename file name without extension
 * @param array  $columns  db_column => label
 * @param array  $rows     associative rows
 * @param string $title    document title
 * @return void
 */
function of_export_send($format, $basename, array $columns, array $rows, $title = 'Data')
{
    $format = in_array($format, of_export_formats(), true) ? $format : 'csv';
    $meta = of_export_meta($format);
    $filename = preg_replace('/[^A-Za-z0-9_\-]/', '_', $basename) . '.' . $meta['ext'];

    $body = of_export_build($format, $columns, $rows, $title);

    // Drop any buffered layout output: the body must be the file itself.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: ' . $meta['type']);
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($body));

    echo $body;
    exit;
}

/**
 * Build the exported document as a string.
 *
 * @param string $format
 * @param array  $columns
 * @param array  $rows
 * @param string $title
 * @return string
 */
function of_export_build($format, array $columns, array $rows, $title = 'Data')
{
    switch ($format) {
        case 'xlsx':
            return of_export_xlsx($columns, $rows, $title);
        case 'docx':
            return of_export_docx($columns, $rows, $title);
        case 'pdf':
            return of_export_pdf($columns, $rows, $title);
        case 'csv':
        default:
            return of_export_csv($columns, $rows);
    }
}

/* ==================================================================
 * CSV
 * ================================================================== */

/**
 * CSV with a UTF-8 BOM (Excel opens Arabic correctly).
 *
 * @param array $columns
 * @param array $rows
 * @return string
 */
function of_export_csv(array $columns, array $rows)
{
    $fh = fopen('php://temp', 'r+');
    fwrite($fh, "\xEF\xBB\xBF");
    fputcsv($fh, array_values($columns));

    foreach ($rows as $row) {
        $line = array();
        foreach (array_keys($columns) as $key) {
            $cell = of_export_cell($row[$key] ?? '');
            // Prevent spreadsheet formula injection (=, +, -, @ at the start).
            if (preg_match('/^[=+\-@\t\r]/', $cell)) {
                $cell = "'" . $cell;
            }
            $line[] = $cell;
        }
        fputcsv($fh, $line);
    }

    rewind($fh);
    $csv = stream_get_contents($fh);
    fclose($fh);

    return $csv;
}

/**
 * Plain scalar value of a cell.
 *
 * @param mixed $value
 * @return string
 */
function of_export_cell($value)
{
    if ($value === null) {
        return '';
    }
    if (is_bool($value)) {
        return $value ? '1' : '0';
    }
    if (is_array($value)) {
        return json_encode($value, JSON_UNESCAPED_UNICODE);
    }
    return (string) $value;
}

/* ==================================================================
 * XML helpers
 * ================================================================== */

/**
 * Escape text for XML content.
 *
 * @param string $text
 * @return string
 */
function of_export_xml($text)
{
    $text = of_export_cell($text);

    // Strip control characters XML 1.0 does not allow.
    $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text);

    return htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/**
 * Spreadsheet column name for an index: 0 => A, 26 => AA.
 *
 * @param int $index
 * @return string
 */
function of_export_column_letter($index)
{
    $name = '';
    $index = (int) $index;
    do {
        $name = chr(65 + ($index % 26)) . $name;
        $index = intdiv($index, 26) - 1;
    } while ($index >= 0);

    return $name;
}

/**
 * Create a zip file in memory (or temp) from name => content pairs.
 *
 * @param array<string,string> $files
 * @return string binary zip
 */
function of_export_zip(array $files)
{
    $tmp = tempnam(sys_get_temp_dir(), 'ofzip');
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Cannot create zip archive.');
    }
    foreach ($files as $name => $content) {
        $zip->addFromString($name, $content);
    }
    $zip->close();

    $binary = file_get_contents($tmp);
    unlink($tmp);

    return $binary;
}

/* ==================================================================
 * XLSX
 * ================================================================== */

/**
 * Minimal valid XLSX workbook (one sheet, inline strings).
 *
 * @param array  $columns
 * @param array  $rows
 * @param string $sheetTitle
 * @return string binary
 */
function of_export_xlsx(array $columns, array $rows, $sheetTitle = 'Data')
{
    $sheetTitle = substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', (string) $sheetTitle), 0, 31) ?: 'Data';

    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetData>';

    // Header row (bold style s="1").
    $sheet .= '<row r="1">';
    $i = 0;
    foreach ($columns as $label) {
        $ref = of_export_column_letter($i) . '1';
        $sheet .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t xml:space="preserve">' . of_export_xml($label) . '</t></is></c>';
        $i++;
    }
    $sheet .= '</row>';

    // Data rows.
    $rowNum = 1;
    foreach ($rows as $row) {
        $rowNum++;
        $sheet .= '<row r="' . $rowNum . '">';
        $i = 0;
        foreach (array_keys($columns) as $key) {
            $value = $row[$key] ?? '';
            $ref = of_export_column_letter($i) . $rowNum;
            if (is_int($value) || is_float($value) || (is_string($value) && $value !== '' && is_numeric($value) && strlen($value) < 15 && $value[0] !== '0')) {
                $sheet .= '<c r="' . $ref . '"><v>' . of_export_xml($value) . '</v></c>';
            } else {
                $sheet .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . of_export_xml($value) . '</t></is></c>';
            }
            $i++;
        }
        $sheet .= '</row>';
    }

    $sheet .= '</sheetData></worksheet>';

    $files = array(
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>',
        'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . of_export_xml($sheetTitle) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>',
        'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>',
        'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border/></borders>'
            . '<cellStyleXfs count="1"><xf/></cellStyleXfs>'
            . '<cellXfs count="2"><xf xfId="0"/><xf fontId="1" xfId="0" applyFont="1"/></cellXfs>'
            . '</styleSheet>',
        'xl/worksheets/sheet1.xml' => $sheet,
    );

    return of_export_zip($files);
}

/* ==================================================================
 * DOCX
 * ================================================================== */

/**
 * Minimal valid DOCX with a title and a table.
 *
 * @param array  $columns
 * @param array  $rows
 * @param string $title
 * @return string binary
 */
function of_export_docx(array $columns, array $rows, $title = 'Data')
{
    $cell = function ($text, $bold = false) {
        return '<w:tc><w:tcPr><w:tcW w:w="0" w:type="auto"/></w:tcPr><w:p><w:r>'
            . ($bold ? '<w:rPr><w:b/></w:rPr>' : '')
            . '<w:t xml:space="preserve">' . of_export_xml($text) . '</w:t></w:r></w:p></w:tc>';
    };

    $doc = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . '<w:body>'
        . '<w:p><w:pPr><w:pStyle w:val="Title"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="32"/></w:rPr><w:t xml:space="preserve">' . of_export_xml($title) . '</w:t></w:r></w:p>'
        . '<w:p><w:r><w:t xml:space="preserve">' . of_export_xml(date('Y-m-d H:i')) . '</w:t></w:r></w:p>'
        . '<w:tbl><w:tblPr><w:tblStyle w:val="TableGrid"/><w:tblW w:w="0" w:type="auto"/></w:tblPr>';

    $doc .= '<w:tr>' . implode('', array_map(function ($label) use ($cell) {
        return $cell($label, true);
    }, array_values($columns))) . '</w:tr>';

    foreach ($rows as $row) {
        $cells = '';
        foreach (array_keys($columns) as $key) {
            $cells .= $cell($row[$key] ?? '');
        }
        $doc .= '<w:tr>' . $cells . '</w:tr>';
    }

    $doc .= '</w:tbl><w:p/><w:sectPr/></w:body></w:document>';

    $files = array(
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>',
        'word/document.xml' => $doc,
    );

    return of_export_zip($files);
}

/* ==================================================================
 * PDF
 * ================================================================== */

/**
 * Simple text/table PDF (A4 portrait, Helvetica).
 *
 * Note: the PDF standard fonts are single-byte (WinAnsi), so non-Latin
 * text (Arabic, ...) is shown as "?" - use XLSX/DOCX/CSV for full Unicode.
 *
 * @param array  $columns
 * @param array  $rows
 * @param string $title
 * @return string binary
 */
function of_export_pdf(array $columns, array $rows, $title = 'Data')
{
    $pageWidth = 595;   // A4 points
    $pageHeight = 842;
    $margin = 36;
    $rowHeight = 16;
    $fontSize = 8;
    $rowsPerPage = (int) floor(($pageHeight - $margin * 2 - 60) / $rowHeight);

    $dataRows = array();
    foreach ($rows as $row) {
        $line = array();
        foreach (array_keys($columns) as $key) {
            $line[] = of_export_pdf_text($row[$key] ?? '');
        }
        $dataRows[] = $line;
    }

    // Column widths proportional to the longest content (capped).
    $headers = array_map('of_export_pdf_text', array_values($columns));
    $count = count($headers) ?: 1;
    $widths = array();
    for ($i = 0; $i < $count; $i++) {
        $max = mb_strlen($headers[$i], 'UTF-8');
        foreach ($dataRows as $line) {
            $max = max($max, mb_strlen($line[$i] ?? '', 'UTF-8'));
        }
        $widths[$i] = min(max($max, 6), 40);
    }
    $totalUnits = array_sum($widths) ?: 1;
    $usable = $pageWidth - $margin * 2;
    foreach ($widths as $i => $units) {
        $widths[$i] = $usable * ($units / $totalUnits);
    }

    $pages = array_chunk($dataRows, max(10, $rowsPerPage));
    if (empty($pages)) {
        $pages = array(array());
    }

    $objects = array();
    $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objects[] = '__PAGES__';
    $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

    $pageIds = array();
    $pageContents = array();
    $pageNumber = 0;
    foreach ($pages as $pageRows) {
        $pageNumber++;
        $stream = of_export_pdf_page($title, $headers, $widths, $pageRows, $margin, $pageHeight, $pageWidth, $rowHeight, $fontSize, $pageNumber, count($pages));
        $streamId = count($objects) + 1;
        $objects[] = $stream;
        $pageContents[] = $streamId;
    }
    foreach ($pageContents as $streamId) {
        $pageIds[] = count($objects) + 1;
        $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $pageWidth . ' ' . $pageHeight . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $streamId . ' 0 R >>';
    }
    $kids = array();
    foreach ($pageIds as $pid) {
        $kids[] = $pid . ' 0 R';
    }
    $objects[1] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($pageIds) . ' >>';

    // Serialize with a valid xref table.
    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = array();
    foreach ($objects as $i => $obj) {
        $offsets[$i + 1] = strlen($pdf);
        $pdf .= ($i + 1) . " 0 obj\n" . $obj . "\nendobj\n";
    }
    $xrefPos = strlen($pdf);
    $pdf .= 'xref' . "\n0 " . (count($objects) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i <= count($objects); $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= 'trailer' . "\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefPos . "\n%%EOF";

    return $pdf;
}

/**
 * PDF text: Latin-1 transliteration, non-encodable characters become "?".
 *
 * @param mixed $text
 * @return string
 */
function of_export_pdf_text($text)
{
    $text = of_export_cell($text);
    if ($text === '') {
        return '';
    }

    $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
    if ($converted === false) {
        $converted = preg_replace('/[^\x20-\x7E]/u', '?', $text);
    }

    return $converted;
}

/**
 * Escape a string for a PDF literal string.
 *
 * @param string $text
 * @return string
 */
function of_export_pdf_escape($text)
{
    return str_replace(array('\\', '(', ')', "\r", "\n"), array('\\\\', '\\(', '\\)', '', ' '), $text);
}

/**
 * One table row as PDF text operators.
 *
 * @return string
 */
function of_export_pdf_line(array $cells, array $widths, $x, $y, $bold, $fontSize)
{
    $op = '';
    $cursor = $x;
    foreach ($widths as $i => $width) {
        $text = isset($cells[$i]) ? (string) $cells[$i] : '';
        // Truncate to what fits the column (approx 0.55 * font size per char).
        $maxChars = max(1, (int) floor($width / ($fontSize * 0.55)));
        if (mb_strlen($text, 'UTF-8') > $maxChars) {
            $text = mb_substr($text, 0, $maxChars - 1, 'UTF-8') . '…';
            $text = of_export_pdf_text($text);
        }
        $op .= "BT\n/" . ($bold ? 'F2' : 'F1') . " {$fontSize} Tf\n{$cursor} {$y} Td\n(" . of_export_pdf_escape($text) . ") Tj\nET\n";
        $cursor += $width;
    }

    return $op;
}

/**
 * Full content stream for one PDF page.
 *
 * @return string object body with stream
 */
function of_export_pdf_page($title, array $headers, array $widths, array $pageRows, $margin, $pageHeight, $pageWidth, $rowHeight, $fontSize, $pageNumber, $pageCount)
{
    $y = $pageHeight - $margin - 10;
    $content = "BT\n/F2 14 Tf\n{$margin} {$y} Td\n(" . of_export_pdf_escape($title) . ") Tj\nET\n";
    $y -= 18;
    $content .= "BT\n/F1 8 Tf\n{$margin} {$y} Td\n(" . of_export_pdf_escape(date('Y-m-d H:i') . '  -  page ' . $pageNumber . '/' . $pageCount) . ") Tj\nET\n";
    $y -= 14;

    $content .= of_export_pdf_line($headers, $widths, $margin, $y, true, $fontSize);
    $y -= $rowHeight;
    $content .= "0 0 0 rg\n{$margin} {$y} " . ($pageWidth - $margin * 2) . " 0.7 re f\n0 g\n";
    $y -= 8;

    foreach ($pageRows as $line) {
        $content .= of_export_pdf_line($line, $widths, $margin, $y, false, $fontSize);
        $y -= $rowHeight;
    }

    return "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
}
