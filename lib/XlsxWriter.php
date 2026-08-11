<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/**
 * Minimal OOXML (.xlsx) writer.
 */
final class XlsxWriter
{
    /**
     * @param list<string> $headers
     * @param list<list<string>> $rows
     * @param array<int, array<int, string>> $rowFills map rowIndex => [colIndex => fillRgb]
     */
    public static function write(string $path, array $headers, array $rows, array $rowFills = []): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $fillColors = ['FFFFFFFF' => 0];
        $cellStyles = []; // "fillRgb|fontBold" => styleIndex
        $cellStyles['FFFFFFFF|0'] = 0; // default
        $styleForCell = []; // "r,c" => styleIndex

        foreach ($rowFills as $rIdx => $cols) {
            if (!is_array($cols)) {
                continue;
            }
            foreach ($cols as $cIdx => $rgb) {
                $rgb = strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', (string) $rgb) ?? '');
                if (strlen($rgb) === 6) {
                    $rgb = 'FF' . $rgb;
                }
                if (strlen($rgb) !== 8) {
                    continue;
                }
                if (!isset($fillColors[$rgb])) {
                    $fillColors[$rgb] = count($fillColors);
                }
                $key = $rgb . '|0';
                if (!isset($cellStyles[$key])) {
                    $cellStyles[$key] = count($cellStyles);
                }
                $styleForCell[((int) $rIdx) . ',' . ((int) $cIdx)] = $cellStyles[$key];
            }
        }

        $sheetXml = self::buildSheetXml($headers, $rows, $styleForCell);
        $stylesXml = self::buildStylesXml($fillColors, $cellStyles);
        $workbookXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Compare Result" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>
XML;
        $workbookRels = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;
        $rootRels = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;
        $contentTypes = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML;

        if (is_file($path)) {
            @unlink($path);
        }

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE) !== true) {
            throw new RuntimeException('无法创建输出 Excel 文件。');
        }

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();
    }

    /**
     * @param list<string> $headers
     * @param list<list<string>> $rows
     * @param array<string, int> $styleForCell
     */
    private static function buildSheetXml(array $headers, array $rows, array $styleForCell): string
    {
        $colCount = max(count($headers), 1);
        foreach ($rows as $row) {
            $colCount = max($colCount, count($row));
        }

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $xml .= '<sheetData>';

        // Header row (Excel row 1)
        $xml .= '<row r="1">';
        for ($c = 0; $c < $colCount; $c++) {
            $ref = self::cellRef(0, $c);
            $value = $headers[$c] ?? '';
            $xml .= self::inlineCell($ref, $value, 0);
        }
        $xml .= '</row>';

        $excelRow = 2;
        foreach ($rows as $rIdx => $row) {
            $xml .= '<row r="' . $excelRow . '">';
            for ($c = 0; $c < $colCount; $c++) {
                $ref = self::cellRef($excelRow - 1, $c);
                $value = isset($row[$c]) ? (string) $row[$c] : '';
                $style = $styleForCell[$rIdx . ',' . $c] ?? 0;
                $xml .= self::inlineCell($ref, $value, $style);
            }
            $xml .= '</row>';
            $excelRow++;
        }

        $xml .= '</sheetData></worksheet>';
        return $xml;
    }

    /**
     * @param array<string, int> $fillColors
     * @param array<string, int> $cellStyles
     */
    private static function buildStylesXml(array $fillColors, array $cellStyles): string
    {
        // Ensure fills are ordered by index
        $fillsByIndex = [];
        foreach ($fillColors as $rgb => $idx) {
            $fillsByIndex[$idx] = $rgb;
        }
        ksort($fillsByIndex);

        $fillsXml = '';
        foreach ($fillsByIndex as $rgb) {
            if ($rgb === 'FFFFFFFF') {
                $fillsXml .= '<fill><patternFill patternType="none"/></fill>';
            } else {
                $fillsXml .= '<fill><patternFill patternType="solid"><fgColor rgb="'
                    . self::xml($rgb) . '"/><bgColor indexed="64"/></patternFill></fill>';
            }
        }

        $cellXfs = '';
        $stylesByIndex = [];
        foreach ($cellStyles as $key => $idx) {
            $stylesByIndex[$idx] = $key;
        }
        ksort($stylesByIndex);

        foreach ($stylesByIndex as $key) {
            [$rgb, $bold] = explode('|', $key);
            $fillId = $fillColors[$rgb] ?? 0;
            $cellXfs .= '<xf numFmtId="0" fontId="0" fillId="' . $fillId
                . '" borderId="0" xfId="0" applyFill="1"/>';
            unset($bold);
        }

        $fillCount = count($fillsByIndex);
        $xfCount = count($stylesByIndex);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="' . $fillCount . '">' . $fillsXml . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="' . $xfCount . '">' . $cellXfs . '</cellXfs>'
            . '</styleSheet>';
    }

    private static function inlineCell(string $ref, string $value, int $styleIndex): string
    {
        $s = $styleIndex > 0 ? ' s="' . $styleIndex . '"' : '';
        if ($value === '') {
            return '<c r="' . $ref . '"' . $s . '/>';
        }

        return '<c r="' . $ref . '"' . $s . ' t="inlineStr"><is><t>'
            . self::xml($value) . '</t></is></c>';
    }

    private static function cellRef(int $rowIndex0, int $colIndex0): string
    {
        return column_index_to_letter($colIndex0) . (string) ($rowIndex0 + 1);
    }

    private static function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
