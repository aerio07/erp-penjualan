<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pure-PHP OOXML (.xlsx) generator from HTML report tables.
 * Uses built-in DOMDocument + zlib (no ext-zip or external package required).
 */
class XlsxExportService
{
    /**
     * Convert an HTML table document (from a Blade Excel view) into a native .xlsx download response.
     */
    public function downloadFromHtml(string $html, string $filename, string $sheetName = 'Report'): Response
    {
        $xlsxFilename = preg_replace('/\.xls$/i', '.xlsx', $filename);
        if (!str_ends_with(strtolower($xlsxFilename), '.xlsx')) {
            $xlsxFilename .= '.xlsx';
        }

        $binary = $this->buildXlsxBinary($html, $sheetName);

        return response($binary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $xlsxFilename . '"',
            'Content-Length'      => (string) strlen($binary),
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }

    /**
     * Parse HTML tables and build a valid OOXML .xlsx ZIP binary.
     */
    public function buildXlsxBinary(string $html, string $sheetName = 'Report'): string
    {
        $parsed = $this->parseHtmlToGrid($html);
        $sheetXml = $this->buildSheetXml($parsed['rows'], $parsed['merges'], $parsed['colWidths']);
        $stylesXml = $this->buildStylesXml();
        $safeSheet = htmlspecialchars(mb_substr($sheetName, 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';

        $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $safeSheet . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';

        $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        return $this->createZip([
            '[Content_Types].xml'        => $contentTypesXml,
            '_rels/.rels'                => $relsXml,
            'xl/workbook.xml'            => $workbookXml,
            'xl/_rels/workbook.xml.rels' => $workbookRelsXml,
            'xl/styles.xml'              => $stylesXml,
            'xl/worksheets/sheet1.xml'   => $sheetXml,
        ]);
    }

    /**
     * Parse HTML <table> elements into a 2D cell grid with rowspan/colspan merges and style hints.
     */
    private function parseHtmlToGrid(string $html): array
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $tables = $xpath->query('//table');

        $rows = [];
        $merges = [];
        $colWidths = [];
        $rowCursor = 1;

        foreach ($tables as $tableIndex => $table) {
            if ($tableIndex > 0) {
                $rowCursor++; // Blank separator row between tables
            }

            $occupied = [];
            $trNodes = $xpath->query('.//tr', $table);

            foreach ($trNodes as $tr) {
                if (!$tr instanceof DOMElement) {
                    continue;
                }

                $inThead = $this->hasAncestorTag($tr, 'thead');
                $trClass = strtolower($tr->getAttribute('class') . ' ' . $tr->getAttribute('style'));
                $isTotalRow = str_contains($trClass, 'font-bold') || str_contains($trClass, '#f8fafc') || str_contains($trClass, '#f1f5f9');

                $colCursor = 1;
                $cellNodes = [];
                foreach ($tr->childNodes as $child) {
                    if ($child instanceof DOMElement && in_array(strtolower($child->tagName), ['th', 'td'], true)) {
                        $cellNodes[] = $child;
                    }
                }

                foreach ($cellNodes as $cell) {
                    while (isset($occupied[$rowCursor][$colCursor])) {
                        $colCursor++;
                    }

                    $colspan = max(1, (int) ($cell->getAttribute('colspan') ?: 1));
                    $rowspan = max(1, (int) ($cell->getAttribute('rowspan') ?: 1));
                    $rawText = preg_replace('/\s+/u', ' ', trim(html_entity_decode($cell->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                    $isHeader = $inThead || strtolower($cell->tagName) === 'th';

                    $cellClass = strtolower($cell->getAttribute('class') . ' ' . $cell->getAttribute('style'));
                    $noBorder = str_contains($cellClass, 'border:none') || str_contains($cellClass, 'border: none');
                    $isTitle = $noBorder && (str_contains($cellClass, 'font-bold') || str_contains($cellClass, 'font-size:14') || str_contains($cellClass, 'font-size: 14'));
                    $isRight = str_contains($cellClass, 'text-right') || str_contains($cellClass, 'text-align: right') || str_contains($cellClass, 'text-align:right');
                    $isCenter = str_contains($cellClass, 'text-center') || str_contains($cellClass, 'text-align: center') || str_contains($cellClass, 'text-align:center');
                    $isBold = $isHeader || $isTotalRow || str_contains($cellClass, 'font-bold') || str_contains($cellClass, 'font-weight: bold');

                    $numeric = null;
                    if (!$isHeader && $rawText !== '' && $rawText !== '-' && $this->isNumericValue($rawText)) {
                        $numeric = (float) $rawText;
                    }

                    $styleId = $this->resolveStyleId($isTitle, $noBorder, $isHeader, $isTotalRow, $isBold, $isRight, $isCenter, $numeric !== null && !$isCenter);
                    if ($numeric !== null && $isCenter && !str_contains($rawText, '.')) {
                        $styleId = 10;
                    } elseif ($numeric !== null && $isCenter) {
                        $styleId = 5;
                    }

                    $rows[$rowCursor][$colCursor] = [
                        'value'   => $numeric !== null ? $numeric : $rawText,
                        'numeric' => $numeric !== null,
                        'style'   => $styleId,
                    ];

                    // Track column width only for non-colspan cells (or distribute for colspan)
                    $displayLen = mb_strlen($numeric !== null ? number_format($numeric, 2, '.', ',') : $rawText);
                    if ($colspan === 1 && !$noBorder) {
                        $colWidths[$colCursor] = max($colWidths[$colCursor] ?? 8, min(48, $displayLen + 4));
                    }

                    // Fill occupied cells for rowspan/colspan & record merge range
                    for ($r = $rowCursor; $r < $rowCursor + $rowspan; $r++) {
                        for ($c = $colCursor; $c < $colCursor + $colspan; $c++) {
                            $occupied[$r][$c] = true;
                            if ($r !== $rowCursor || $c !== $colCursor) {
                                $rows[$r][$c] = [
                                    'value'   => '',
                                    'numeric' => false,
                                    'style'   => $styleId,
                                ];
                            }
                        }
                    }

                    if ($colspan > 1 || $rowspan > 1) {
                        $merges[] = $this->colLetter($colCursor) . $rowCursor . ':' . $this->colLetter($colCursor + $colspan - 1) . ($rowCursor + $rowspan - 1);
                    }

                    $colCursor += $colspan;
                }

                $rowCursor++;
            }
        }

        return compact('rows', 'merges', 'colWidths');
    }

    private function hasAncestorTag(DOMElement $el, string $tag): bool
    {
        $p = $el->parentNode;
        while ($p instanceof DOMElement) {
            if (strtolower($p->tagName) === $tag) {
                return true;
            }
            $p = $p->parentNode;
        }
        return false;
    }

    private function isNumericValue(string $val): bool
    {
        // Match plain integer/decimal strings like 100, -91500, 1234.56 (not dates or codes like 010.001)
        return (bool) preg_match('/^-?\d+(\.\d+)?$/', $val) && !preg_match('/^0\d+$/', $val);
    }

    /**
     * Style IDs:
     * 0: default text (left, thin border)
     * 1: title (bold 13pt, no border)
     * 2: subtitle (10pt, no border)
     * 3: header (bold white/slate or slate bg #E2E8F0, center, wrap, thin border)
     * 4: data center (thin border)
     * 5: data number right (#,##0.00, thin border)
     * 6: data text right (thin border)
     * 7: total/bold text left (bg #F1F5F9, bold, thin border)
     * 8: total/bold number right (bg #F1F5F9, bold, #,##0.00, thin border)
     * 9: total/bold center (bg #F1F5F9, bold, thin border)
     */
    private function resolveStyleId(
        bool $isTitle,
        bool $noBorder,
        bool $isHeader,
        bool $isTotalRow,
        bool $isBold,
        bool $isRight,
        bool $isCenter,
        bool $isNumeric
    ): int {
        if ($isTitle) return 1;
        if ($noBorder) return 2;
        if ($isHeader) return 3;
        if ($isTotalRow || $isBold) {
            if ($isNumeric || $isRight) return 8;
            if ($isCenter) return 9;
            return 7;
        }
        if ($isNumeric) {
            if ($isCenter && !str_contains((string) $isNumeric, '.')) {
                return 10;
            }
            return 5;
        }
        if ($isRight) return 6;
        if ($isCenter) return 4;
        return 0;
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts>'
            . '<fonts count="4">'
            . '<font><sz val="10"/><name val="Calibri"/><color rgb="FF1E293B"/></font>'
            . '<font><b/><sz val="13"/><name val="Calibri"/><color rgb="FF0F172A"/></font>'
            . '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>'
            . '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF0F172A"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="11">'
            // 0: default text
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyAlignment="1" applyBorder="1"><alignment vertical="center" wrapText="1"/></xf>'
            // 1: title
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            // 2: subtitle
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf>'
            // 3: header
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 4: data center
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 5: data number right
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 6: data text right
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 7: total/bold left
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            // 8: total/bold number right
            . '<xf numFmtId="164" fontId="3" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 9: total/bold center
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 10: data integer center
            . '<xf numFmtId="1" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function buildSheetXml(array $rows, array $merges, array $colWidths): string
    {
        $maxCol = 1;
        foreach ($rows as $cols) {
            if (!empty($cols)) {
                $maxCol = max($maxCol, max(array_keys($cols)));
            }
        }

        $colsXml = '<cols>';
        for ($c = 1; $c <= $maxCol; $c++) {
            $w = $colWidths[$c] ?? 14;
            $colsXml .= '<col min="' . $c . '" max="' . $c . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetDataXml = '<sheetData>';
        ksort($rows);
        foreach ($rows as $rIdx => $cols) {
            ksort($cols);
            $sheetDataXml .= '<row r="' . $rIdx . '">';
            foreach ($cols as $cIdx => $cell) {
                $ref = $this->colLetter($cIdx) . $rIdx;
                $s = $cell['style'];
                if ($cell['numeric']) {
                    $sheetDataXml .= '<c r="' . $ref . '" s="' . $s . '"><v>' . $cell['value'] . '</v></c>';
                } else {
                    $escaped = htmlspecialchars((string) $cell['value'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $sheetDataXml .= '<c r="' . $ref . '" t="inlineStr" s="' . $s . '"><is><t>' . $escaped . '</t></is></c>';
                }
            }
            $sheetDataXml .= '</row>';
        }
        $sheetDataXml .= '</sheetData>';

        $mergeXml = '';
        if (!empty($merges)) {
            $mergeXml = '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $m) {
                $mergeXml .= '<mergeCell ref="' . $m . '"/>';
            }
            $mergeXml .= '</mergeCells>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . $sheetDataXml
            . $mergeXml
            . '</worksheet>';
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = intdiv($index - 1, 26);
        }
        return $letter;
    }

    /**
     * Build a standard ZIP archive in memory using deflate (no ext-zip needed).
     */
    private function createZip(array $files): string
    {
        $data = '';
        $centralDir = '';
        $offset = 0;

        foreach ($files as $name => $content) {
            $nameLen = strlen($name);
            $uncompressedLen = strlen($content);
            $crc = crc32($content);
            $compressed = gzdeflate($content, 6);
            $compressedLen = strlen($compressed);

            $localHeader = "\x50\x4b\x03\x04"
                . "\x14\x00"         // version needed (2.0)
                . "\x00\x00"         // flags
                . "\x08\x00"         // compression: deflate (8)
                . "\x00\x00\x00\x00" // mod time/date
                . pack('V', $crc)
                . pack('V', $compressedLen)
                . pack('V', $uncompressedLen)
                . pack('v', $nameLen)
                . "\x00\x00"         // extra len
                . $name;

            $data .= $localHeader . $compressed;

            $centralDir .= "\x50\x4b\x01\x02"
                . "\x14\x00"         // version made by
                . "\x14\x00"         // version needed
                . "\x00\x00"         // flags
                . "\x08\x00"         // compression: deflate
                . "\x00\x00\x00\x00" // mod time/date
                . pack('V', $crc)
                . pack('V', $compressedLen)
                . pack('V', $uncompressedLen)
                . pack('v', $nameLen)
                . "\x00\x00"         // extra len
                . "\x00\x00"         // comment len
                . "\x00\x00"         // disk start
                . "\x00\x00"         // internal attrs
                . "\x00\x00\x00\x00" // external attrs
                . pack('V', $offset)
                . $name;

            $offset += strlen($localHeader) + $compressedLen;
        }

        $count = count($files);
        $endOfCentral = "\x50\x4b\x05\x06"
            . "\x00\x00\x00\x00"
            . pack('v', $count)
            . pack('v', $count)
            . pack('V', strlen($centralDir))
            . pack('V', strlen($data))
            . "\x00\x00";

        return $data . $centralDir . $endOfCentral;
    }
}
