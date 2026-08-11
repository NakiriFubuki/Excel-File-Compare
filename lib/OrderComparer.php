<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/SpreadsheetReader.php';
require_once __DIR__ . '/XlsxWriter.php';

/**
 * Compare Order IDs from an orders master file against an income file.
 */
final class OrderComparer
{
    /**
     * @return array{
     *   total: int,
     *   matched: int,
     *   missing: int,
     *   output_file: string,
     *   output_name: string,
     *   preview: list<array{order_id: string, match: string, status: string}>
     * }
     */
    public static function compare(
        string $ordersPath,
        ?string $ordersSheet,
        string $ordersIdCol,
        string $ordersStatusCol,
        int $ordersHeaderRow,
        string $incomePath,
        ?string $incomeSheet,
        string $incomeIdCol,
        int $incomeHeaderRow,
        string $outputDir
    ): array {
        $ordersIdCol = strtoupper(trim($ordersIdCol));
        $ordersStatusCol = strtoupper(trim($ordersStatusCol));
        $incomeIdCol = strtoupper(trim($incomeIdCol));

        if ($ordersIdCol === '' || $ordersStatusCol === '' || $incomeIdCol === '') {
            throw new InvalidArgumentException('请指定 Order ID / Status 列。');
        }
        if ($ordersHeaderRow < 1 || $incomeHeaderRow < 1) {
            throw new InvalidArgumentException('表头行必须 >= 1。');
        }
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0775, true);
        }

        $ordersReader = new SpreadsheetReader($ordersPath);
        $incomeReader = new SpreadsheetReader($incomePath);

        $orderRows = $ordersReader->readColumnSet(
            $ordersSheet,
            [
                'id' => $ordersIdCol,
                'status' => $ordersStatusCol,
            ],
            $ordersHeaderRow,
            true
        );

        $incomeRows = $incomeReader->readColumns(
            $incomeSheet,
            [$incomeIdCol],
            $incomeHeaderRow,
            true
        );

        $incomeSet = [];
        foreach ($incomeRows as $row) {
            $id = normalize_order_id((string) ($row[$incomeIdCol] ?? ''));
            if ($id === '') {
                continue;
            }
            $incomeSet[$id] = true;
        }

        $headers = [
            'Order ID — Orders File',
            'Matching Order ID — Income File',
            'Order Status',
        ];

        $outRows = [];
        $rowFills = [];
        $preview = [];
        $matched = 0;
        $missing = 0;
        $total = 0;

        foreach ($orderRows as $row) {
            $orderId = normalize_order_id((string) ($row['id'] ?? ''));
            if ($orderId === '') {
                continue;
            }

            $status = trim((string) ($row['status'] ?? ''));
            $total++;

            if (isset($incomeSet[$orderId])) {
                $matchValue = $orderId;
                $matched++;
            } else {
                $matchValue = 'MISSING';
                $missing++;
                $rowFills[count($outRows)] = [1 => 'FFFF6B6B'];
            }

            $outRows[] = [$orderId, $matchValue, $status];

            if (count($preview) < 50) {
                $preview[] = [
                    'order_id' => $orderId,
                    'match' => $matchValue,
                    'status' => $status,
                ];
            }
        }

        $outputName = 'compare_result_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.xlsx';
        $outputFile = rtrim($outputDir, '/\\') . DIRECTORY_SEPARATOR . $outputName;

        XlsxWriter::write($outputFile, $headers, $outRows, $rowFills);

        return [
            'total' => $total,
            'matched' => $matched,
            'missing' => $missing,
            'output_file' => $outputFile,
            'output_name' => $outputName,
            'preview' => $preview,
        ];
    }
}
