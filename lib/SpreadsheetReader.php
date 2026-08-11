<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/**
 * Lightweight streaming reader for .xlsx and .csv.
 */
final class SpreadsheetReader
{
    private string $path;
    private string $ext;

    /** @var list<string>|null */
    private ?array $sharedStrings = null;

    public function __construct(string $path)
    {
        if (!is_file($path)) {
            throw new RuntimeException('找不到文件。');
        }

        $this->path = $path;
        $this->ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (!in_array($this->ext, ['xlsx', 'csv'], true)) {
            throw new RuntimeException('只支持 .xlsx 和 .csv 文件。');
        }
    }

    /** @return list<string> */
    public function listSheets(): array
    {
        if ($this->ext === 'csv') {
            return ['Sheet1'];
        }

        $zip = new ZipArchive();
        if ($zip->open($this->path) !== true) {
            throw new RuntimeException('无法打开 Excel 文件。');
        }

        $workbook = $zip->getFromName('xl/workbook.xml');
        if ($workbook === false) {
            $zip->close();
            throw new RuntimeException('Excel 缺少 workbook.xml。');
        }

        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $zip->close();

        $rels = [];
        if ($relsXml !== false) {
            $relsDoc = @simplexml_load_string($relsXml);
            if ($relsDoc !== false) {
                foreach ($relsDoc->Relationship as $rel) {
                    $id = (string) $rel['Id'];
                    $target = (string) $rel['Target'];
                    if ($id !== '' && $target !== '') {
                        $rels[$id] = $target;
                    }
                }
            }
        }

        $doc = @simplexml_load_string($workbook);
        if ($doc === false) {
            throw new RuntimeException('无法解析 workbook.xml。');
        }

        $ns = $doc->getNamespaces(true);
        $main = $ns[''] ?? null;
        $rNs = $ns['r'] ?? 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

        $sheetsNode = $main ? $doc->children($main)->sheets : $doc->sheets;
        $names = [];
        foreach ($sheetsNode->sheet as $sheet) {
            $attrs = $sheet->attributes();
            $name = (string) ($attrs['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $rAttrs = $sheet->attributes($rNs);
            $rId = (string) ($rAttrs['id'] ?? '');
            if ($rId !== '' && isset($rels[$rId])) {
                $names[] = $name;
            } else {
                $names[] = $name;
            }
        }

        if ($names === []) {
            throw new RuntimeException('未找到工作表。');
        }

        return $names;
    }

    /**
     * @return array{
     *   sheet: string,
     *   sheets: list<string>,
     *   headers: list<array{letter: string, index: int, value: string}>,
     *   preview_rows: list<list<string>>,
     *   max_column: string
     * }
     */
    public function inspect(?string $sheet = null, int $headerRow = 1, int $previewRows = 5): array
    {
        if ($headerRow < 1) {
            throw new InvalidArgumentException('表头行必须 >= 1。');
        }
        if ($previewRows < 0) {
            $previewRows = 0;
        }

        $sheets = $this->listSheets();
        $sheetName = $this->resolveSheet($sheet, $sheets);

        if ($this->ext === 'csv') {
            return $this->inspectCsv($sheetName, $sheets, $headerRow, $previewRows);
        }

        return $this->inspectXlsx($sheetName, $sheets, $headerRow, $previewRows);
    }

    /**
     * Read selected columns. Returns associative rows keyed by column letter.
     *
     * @param list<string> $columnLetters
     * @return list<array<string, string>>
     */
    public function readColumns(
        ?string $sheet,
        array $columnLetters,
        int $headerRow = 1,
        bool $skipHeader = true
    ): array {
        $letters = [];
        foreach ($columnLetters as $letter) {
            $letter = strtoupper(trim((string) $letter));
            if ($letter === '') {
                continue;
            }
            column_letter_to_index($letter);
            $letters[$letter] = true;
        }
        $letters = array_keys($letters);
        if ($letters === []) {
            throw new InvalidArgumentException('请至少指定一列。');
        }

        $sheets = $this->listSheets();
        $sheetName = $this->resolveSheet($sheet, $sheets);

        if ($this->ext === 'csv') {
            return $this->readColumnsCsv($letters, $headerRow, $skipHeader);
        }

        return $this->readColumnsXlsx($sheetName, $letters, $headerRow, $skipHeader);
    }

    /**
     * Convenience wrapper: map named keys to column letters and return rows.
     *
     * @param array<string, string> $columnSet e.g. ['id' => 'A', 'status' => 'B']
     * @return list<array<string, string>>
     */
    public function readColumnSet(
        ?string $sheet,
        array $columnSet,
        int $headerRow = 1,
        bool $skipHeader = true
    ): array {
        if ($columnSet === []) {
            throw new InvalidArgumentException('列集合不能为空。');
        }

        $letters = array_values($columnSet);
        $rawRows = $this->readColumns($sheet, $letters, $headerRow, $skipHeader);

        $out = [];
        foreach ($rawRows as $row) {
            $mapped = [];
            foreach ($columnSet as $key => $letter) {
                $letter = strtoupper(trim($letter));
                $mapped[$key] = $row[$letter] ?? '';
            }
            $out[] = $mapped;
        }

        return $out;
    }

    /** @param list<string> $sheets */
    private function resolveSheet(?string $sheet, array $sheets): string
    {
        if ($sheet === null || trim($sheet) === '') {
            return $sheets[0];
        }

        foreach ($sheets as $name) {
            if (strcasecmp($name, $sheet) === 0) {
                return $name;
            }
        }

        throw new RuntimeException('找不到工作表：' . $sheet);
    }

    /**
     * @param list<string> $sheets
     * @return array{
     *   sheet: string,
     *   sheets: list<string>,
     *   headers: list<array{letter: string, index: int, value: string}>,
     *   preview_rows: list<list<string>>,
     *   max_column: string
     * }
     */
    private function inspectCsv(string $sheetName, array $sheets, int $headerRow, int $previewRows): array
    {
        $fh = fopen($this->path, 'rb');
        if ($fh === false) {
            throw new RuntimeException('无法读取 CSV 文件。');
        }

        $rowNum = 0;
        $headerCells = [];
        $preview = [];
        $maxIndex = -1;

        while (($data = fgetcsv($fh)) !== false) {
            $rowNum++;
            if ($data === [null] || $data === false) {
                continue;
            }

            /** @var list<string|null> $data */
            $cells = [];
            foreach ($data as $i => $value) {
                $cells[$i] = trim((string) $value);
                if ($cells[$i] !== '') {
                    $maxIndex = max($maxIndex, $i);
                }
            }

            if ($rowNum === $headerRow) {
                $headerCells = $cells;
            } elseif ($rowNum > $headerRow && count($preview) < $previewRows) {
                $preview[] = $this->denseRow($cells, max($maxIndex, count($headerCells) - 1));
            }

            if ($rowNum >= $headerRow && count($preview) >= $previewRows) {
                // Keep scanning a bit for max column width on later rows
                if ($rowNum > $headerRow + $previewRows + 20) {
                    break;
                }
            }
        }
        fclose($fh);

        if ($maxIndex < 0) {
            $maxIndex = 0;
        }

        $headers = [];
        for ($i = 0; $i <= $maxIndex; $i++) {
            $headers[] = [
                'letter' => column_index_to_letter($i),
                'index' => $i,
                'value' => $headerCells[$i] ?? '',
            ];
        }

        return [
            'sheet' => $sheetName,
            'sheets' => $sheets,
            'headers' => $headers,
            'preview_rows' => $preview,
            'max_column' => column_index_to_letter($maxIndex),
        ];
    }

    /**
     * @param list<string> $sheets
     * @return array{
     *   sheet: string,
     *   sheets: list<string>,
     *   headers: list<array{letter: string, index: int, value: string}>,
     *   preview_rows: list<list<string>>,
     *   max_column: string
     * }
     */
    private function inspectXlsx(string $sheetName, array $sheets, int $headerRow, int $previewRows): array
    {
        $this->loadSharedStrings();
        $sheetPath = $this->sheetPathForName($sheetName);

        $zip = new ZipArchive();
        if ($zip->open($this->path) !== true) {
            throw new RuntimeException('无法打开 Excel 文件。');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx_sheet_');
        if ($tmp === false) {
            $zip->close();
            throw new RuntimeException('无法创建临时文件。');
        }

        $stream = $zip->getStream($sheetPath);
        if ($stream === false) {
            $zip->close();
            @unlink($tmp);
            throw new RuntimeException('无法读取工作表：' . $sheetName);
        }

        $out = fopen($tmp, 'wb');
        if ($out === false) {
            fclose($stream);
            $zip->close();
            @unlink($tmp);
            throw new RuntimeException('无法写入临时文件。');
        }
        stream_copy_to_stream($stream, $out);
        fclose($out);
        fclose($stream);
        $zip->close();

        $reader = new XMLReader();
        if (!$reader->open($tmp)) {
            @unlink($tmp);
            throw new RuntimeException('无法解析工作表 XML。');
        }

        $headerMap = [];
        $preview = [];
        $maxIndex = -1;
        $endRow = $headerRow + $previewRows;

        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'row') {
                continue;
            }

            $rAttr = $reader->getAttribute('r');
            $rowNum = $rAttr !== null && $rAttr !== '' ? (int) $rAttr : 0;
            if ($rowNum < 1) {
                continue;
            }
            if ($rowNum > $endRow && $maxIndex >= 0) {
                // Still allow a few more rows to refine max column if needed
                if ($rowNum > $endRow + 30) {
                    break;
                }
            }

            $rowXml = $reader->readOuterXML();
            $cells = $this->parseRowCells($rowXml);
            foreach ($cells as $idx => $value) {
                if ($value !== '') {
                    $maxIndex = max($maxIndex, $idx);
                }
            }

            if ($rowNum === $headerRow) {
                $headerMap = $cells;
            } elseif ($rowNum > $headerRow && count($preview) < $previewRows) {
                $preview[] = $this->denseRow($cells, max($maxIndex, 0));
            }
        }

        $reader->close();
        @unlink($tmp);

        if ($maxIndex < 0) {
            $maxIndex = 0;
        }

        $headers = [];
        for ($i = 0; $i <= $maxIndex; $i++) {
            $headers[] = [
                'letter' => column_index_to_letter($i),
                'index' => $i,
                'value' => $headerMap[$i] ?? '',
            ];
        }

        return [
            'sheet' => $sheetName,
            'sheets' => $sheets,
            'headers' => $headers,
            'preview_rows' => $preview,
            'max_column' => column_index_to_letter($maxIndex),
        ];
    }

    /**
     * @param list<string> $letters
     * @return list<array<string, string>>
     */
    private function readColumnsCsv(array $letters, int $headerRow, bool $skipHeader): array
    {
        $indexes = [];
        foreach ($letters as $letter) {
            $indexes[$letter] = column_letter_to_index($letter);
        }

        $fh = fopen($this->path, 'rb');
        if ($fh === false) {
            throw new RuntimeException('无法读取 CSV 文件。');
        }

        $rows = [];
        $rowNum = 0;
        while (($data = fgetcsv($fh)) !== false) {
            $rowNum++;
            if ($skipHeader && $rowNum <= $headerRow) {
                continue;
            }
            if (!$skipHeader && $rowNum < $headerRow) {
                continue;
            }

            $out = [];
            $hasValue = false;
            foreach ($indexes as $letter => $idx) {
                $value = isset($data[$idx]) ? trim((string) $data[$idx]) : '';
                $out[$letter] = $value;
                if ($value !== '') {
                    $hasValue = true;
                }
            }
            if ($hasValue) {
                $rows[] = $out;
            }
        }
        fclose($fh);

        return $rows;
    }

    /**
     * @param list<string> $letters
     * @return list<array<string, string>>
     */
    private function readColumnsXlsx(string $sheetName, array $letters, int $headerRow, bool $skipHeader): array
    {
        $this->loadSharedStrings();
        $sheetPath = $this->sheetPathForName($sheetName);
        $wanted = [];
        foreach ($letters as $letter) {
            $wanted[$letter] = column_letter_to_index($letter);
        }

        $zip = new ZipArchive();
        if ($zip->open($this->path) !== true) {
            throw new RuntimeException('无法打开 Excel 文件。');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx_sheet_');
        if ($tmp === false) {
            $zip->close();
            throw new RuntimeException('无法创建临时文件。');
        }

        $stream = $zip->getStream($sheetPath);
        if ($stream === false) {
            $zip->close();
            @unlink($tmp);
            throw new RuntimeException('无法读取工作表：' . $sheetName);
        }

        $out = fopen($tmp, 'wb');
        if ($out === false) {
            fclose($stream);
            $zip->close();
            @unlink($tmp);
            throw new RuntimeException('无法写入临时文件。');
        }
        stream_copy_to_stream($stream, $out);
        fclose($out);
        fclose($stream);
        $zip->close();

        $reader = new XMLReader();
        if (!$reader->open($tmp)) {
            @unlink($tmp);
            throw new RuntimeException('无法解析工作表 XML。');
        }

        $rows = [];
        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'row') {
                continue;
            }

            $rAttr = $reader->getAttribute('r');
            $rowNum = $rAttr !== null && $rAttr !== '' ? (int) $rAttr : 0;
            if ($rowNum < 1) {
                continue;
            }

            if ($skipHeader && $rowNum <= $headerRow) {
                $reader->readOuterXML();
                continue;
            }
            if (!$skipHeader && $rowNum < $headerRow) {
                $reader->readOuterXML();
                continue;
            }

            $cells = $this->parseRowCells($reader->readOuterXML());
            $outRow = [];
            $hasValue = false;
            foreach ($wanted as $letter => $idx) {
                $value = $cells[$idx] ?? '';
                $outRow[$letter] = $value;
                if ($value !== '') {
                    $hasValue = true;
                }
            }
            if ($hasValue) {
                $rows[] = $outRow;
            }
        }

        $reader->close();
        @unlink($tmp);

        return $rows;
    }

    private function sheetPathForName(string $sheetName): string
    {
        $zip = new ZipArchive();
        if ($zip->open($this->path) !== true) {
            throw new RuntimeException('无法打开 Excel 文件。');
        }

        $workbook = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($workbook === false || $relsXml === false) {
            $zip->close();
            throw new RuntimeException('Excel 结构不完整。');
        }

        $rels = [];
        $relsDoc = @simplexml_load_string($relsXml);
        if ($relsDoc === false) {
            $zip->close();
            throw new RuntimeException('无法解析 workbook 关系。');
        }
        foreach ($relsDoc->Relationship as $rel) {
            $rels[(string) $rel['Id']] = (string) $rel['Target'];
        }

        $doc = @simplexml_load_string($workbook);
        if ($doc === false) {
            $zip->close();
            throw new RuntimeException('无法解析 workbook.xml。');
        }

        $ns = $doc->getNamespaces(true);
        $main = $ns[''] ?? null;
        $rNs = $ns['r'] ?? 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $sheetsNode = $main ? $doc->children($main)->sheets : $doc->sheets;

        $target = null;
        foreach ($sheetsNode->sheet as $sheet) {
            $name = (string) $sheet['name'];
            if (strcasecmp($name, $sheetName) !== 0) {
                continue;
            }
            $rId = (string) $sheet->attributes($rNs)['id'];
            $target = $rels[$rId] ?? null;
            break;
        }
        $zip->close();

        if ($target === null || $target === '') {
            throw new RuntimeException('找不到工作表路径：' . $sheetName);
        }

        $target = ltrim(str_replace('\\', '/', $target), '/');
        if (str_starts_with($target, 'xl/')) {
            return $target;
        }

        return 'xl/' . $target;
    }

    private function loadSharedStrings(): void
    {
        if ($this->sharedStrings !== null) {
            return;
        }

        $this->sharedStrings = [];
        $zip = new ZipArchive();
        if ($zip->open($this->path) !== true) {
            throw new RuntimeException('无法打开 Excel 文件。');
        }

        $stream = $zip->getStream('xl/sharedStrings.xml');
        if ($stream === false) {
            $zip->close();
            return;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx_sst_');
        if ($tmp === false) {
            fclose($stream);
            $zip->close();
            throw new RuntimeException('无法创建临时文件。');
        }

        $out = fopen($tmp, 'wb');
        if ($out === false) {
            fclose($stream);
            $zip->close();
            @unlink($tmp);
            throw new RuntimeException('无法写入临时文件。');
        }
        stream_copy_to_stream($stream, $out);
        fclose($out);
        fclose($stream);
        $zip->close();

        $reader = new XMLReader();
        if (!$reader->open($tmp)) {
            @unlink($tmp);
            throw new RuntimeException('无法解析 sharedStrings.xml。');
        }

        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'si') {
                continue;
            }

            $siXml = $reader->readOuterXML();
            $si = @simplexml_load_string($siXml);
            if ($si === false) {
                $this->sharedStrings[] = '';
                continue;
            }

            $ns = $si->getNamespaces(true);
            $main = $ns[''] ?? null;
            $node = $main ? $si->children($main) : $si;

            if (isset($node->t)) {
                $this->sharedStrings[] = $this->xmlText((string) $node->t);
                continue;
            }

            $parts = [];
            if (isset($node->r)) {
                foreach ($node->r as $run) {
                    $parts[] = isset($run->t) ? $this->xmlText((string) $run->t) : '';
                }
            }
            $this->sharedStrings[] = implode('', $parts);
        }

        $reader->close();
        @unlink($tmp);
    }

    /**
     * @return array<int, string> columnIndex => value
     */
    private function parseRowCells(string $rowXml): array
    {
        $row = @simplexml_load_string($rowXml);
        if ($row === false) {
            return [];
        }

        $ns = $row->getNamespaces(true);
        $main = $ns[''] ?? null;
        $cells = $main ? $row->children($main)->c : $row->c;

        $out = [];
        foreach ($cells as $c) {
            $ref = (string) $c['r'];
            $letter = cell_ref_column($ref);
            if ($letter === '') {
                continue;
            }
            $idx = column_letter_to_index($letter);
            $type = (string) ($c['t'] ?? '');
            $value = '';

            if ($type === 'inlineStr') {
                if (isset($c->is->t)) {
                    $value = $this->xmlText((string) $c->is->t);
                } elseif (isset($c->is->r)) {
                    $parts = [];
                    foreach ($c->is->r as $run) {
                        $parts[] = isset($run->t) ? $this->xmlText((string) $run->t) : '';
                    }
                    $value = implode('', $parts);
                }
            } elseif ($type === 's') {
                $sstIndex = isset($c->v) ? (int) $c->v : -1;
                $value = ($sstIndex >= 0 && isset($this->sharedStrings[$sstIndex]))
                    ? $this->sharedStrings[$sstIndex]
                    : '';
            } elseif ($type === 'b') {
                $value = (isset($c->v) && (string) $c->v === '1') ? 'TRUE' : 'FALSE';
            } else {
                $value = isset($c->v) ? trim((string) $c->v) : '';
            }

            $out[$idx] = trim($value);
        }

        return $out;
    }

    /**
     * @param array<int, string> $cells
     * @return list<string>
     */
    private function denseRow(array $cells, int $maxIndex): array
    {
        if ($maxIndex < 0) {
            return [];
        }
        $row = [];
        for ($i = 0; $i <= $maxIndex; $i++) {
            $row[] = $cells[$i] ?? '';
        }
        return $row;
    }

    private function xmlText(string $value): string
    {
        return html_entity_decode($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
