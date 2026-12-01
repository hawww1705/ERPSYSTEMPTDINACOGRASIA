<?php

namespace App\Support;

/**
 * Pure-PHP, zero-extension OOXML (.xlsx) generator.
 * Tidak membutuhkan ext-zip maupun ext-gd sehingga 100% kompatibel di container cloud (Railway/Railpack/Docker).
 */
class SimpleXlsxWriter
{
    public static function writeToFile(
        string $filePath,
        string $title,
        string $subtitle,
        array $headers,
        array $rows,
        array $currencyCols = []
    ): string {
        $xmlRows = [];
        $rowNum = 1;

        // Row 1: Title (style 1)
        $xmlRows[] = self::buildRow($rowNum++, [$title], 1);
        // Row 2: Subtitle (style 2)
        $xmlRows[] = self::buildRow($rowNum++, [$subtitle], 2);
        // Row 3: Blank spacer
        $xmlRows[] = self::buildRow($rowNum++, []);
        // Row 4: Table headers (style 3 - bold plum on pastel pink #FBCFE8)
        $xmlRows[] = self::buildRow($rowNum++, $headers, 3);

        // Compute rough auto column widths
        $colWidths = [];
        foreach ($headers as $i => $h) {
            $colWidths[$i] = max(12, mb_strlen((string) $h) + 4);
        }

        // Data rows
        foreach ($rows as $row) {
            $cellsXml = [];
            foreach (array_values($row) as $colIdx => $val) {
                $colRef = self::colLetter($colIdx) . $rowNum;
                $len = mb_strlen((string) $val) + 3;
                $colWidths[$colIdx] = min(44, max($colWidths[$colIdx] ?? 12, $len));

                if (in_array($colIdx, $currencyCols, true) && is_numeric($val)) {
                    $cellsXml[] = '<c r="' . $colRef . '" s="4"><v>' . (float) $val . '</v></c>';
                } elseif (is_int($val) || is_float($val)) {
                    $cellsXml[] = '<c r="' . $colRef . '" s="5"><v>' . $val . '</v></c>';
                } else {
                    $safe = self::xmlEscape((string) $val);
                    $cellsXml[] = '<c r="' . $colRef . '" t="inlineStr" s="0"><is><t>' . $safe . '</t></is></c>';
                }
            }
            $xmlRows[] = '<row r="' . $rowNum . '">' . implode('', $cellsXml) . '</row>';
            $rowNum++;
        }

        $colsXml = '<cols>';
        foreach ($colWidths as $i => $w) {
            $c = $i + 1;
            $colsXml .= '<col min="' . $c . '" max="' . $c . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . '<sheetData>' . implode('', $xmlRows) . '</sheetData>'
            . '</worksheet>';

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
            . '<fonts count="4">'
            . '<font><sz val="10"/><color rgb="FF4A2C4A"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="13"/><color rgb="FF4A2C4A"/><name val="Calibri"/></font>'
            . '<font><sz val="9"/><color rgb="FF8B7A8F"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF4A2C4A"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFBCFE8"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFFBCFE8"/></left><right style="thin"><color rgb="FFFBCFE8"/></right><top style="thin"><color rgb="FFF472B6"/></top><bottom style="thin"><color rgb="FFF472B6"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '</cellXfs>'
            . '</styleSheet>';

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
            . '<sheets><sheet name="Laporan ERP" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';

        $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        $zipBinary = self::buildZip([
            '[Content_Types].xml' => $contentTypesXml,
            '_rels/.rels' => $relsXml,
            'xl/workbook.xml' => $workbookXml,
            'xl/_rels/workbook.xml.rels' => $workbookRelsXml,
            'xl/styles.xml' => $stylesXml,
            'xl/worksheets/sheet1.xml' => $sheetXml,
        ]);

        file_put_contents($filePath, $zipBinary);

        return $filePath;
    }

    protected static function buildRow(int $rowNum, array $values, int $styleIndex = 0): string
    {
        if (empty($values)) {
            return '<row r="' . $rowNum . '"/>';
        }
        $cells = [];
        foreach (array_values($values) as $i => $val) {
            $ref = self::colLetter($i) . $rowNum;
            $cells[] = '<c r="' . $ref . '" t="inlineStr" s="' . $styleIndex . '"><is><t>' . self::xmlEscape((string) $val) . '</t></is></c>';
        }
        return '<row r="' . $rowNum . '">' . implode('', $cells) . '</row>';
    }

    protected static function colLetter(int $index): string
    {
        $letter = '';
        $index++;
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = (int) (($index - $mod) / 26);
        }
        return $letter;
    }

    protected static function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * Pure-PHP ZIP archive builder (PKZIP 2.0) — tidak memerlukan ext-zip.
     */
    protected static function buildZip(array $files): string
    {
        $dataSection = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;
        $useDeflate = function_exists('gzdeflate');

        foreach ($files as $name => $content) {
            $uncompressedLen = strlen($content);
            $crc = crc32($content);
            if ($useDeflate) {
                $compressed = gzdeflate($content, 6);
                $method = 8;
            } else {
                $compressed = $content;
                $method = 0;
            }
            $compressedLen = strlen($compressed);
            $nameLen = strlen($name);

            // Local file header
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034b50,
                20,
                0,
                $method,
                0,
                0,
                $crc,
                $compressedLen,
                $uncompressedLen,
                $nameLen,
                0
            ) . $name;

            $dataSection .= $localHeader . $compressed;

            // Central directory header
            $centralDir .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,
                20,
                0,
                $method,
                0,
                0,
                $crc,
                $compressedLen,
                $uncompressedLen,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            ) . $name;

            $offset += strlen($localHeader) + $compressedLen;
            $count++;
        }

        // End of central directory record
        $eocd = pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            $count,
            $count,
            strlen($centralDir),
            $offset,
            0
        );

        return $dataSection . $centralDir . $eocd;
    }
}
