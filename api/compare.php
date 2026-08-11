<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/OrderComparer.php';

ini_set('memory_limit', '512M');
set_time_limit(300);

ensure_dirs();
cleanup_old_files(__DIR__ . '/../uploads');
cleanup_old_files(__DIR__ . '/../outputs');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => '需要 POST 请求'], 405);
}

try {
    $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '');
    $input = [];
    if (str_contains(strtolower($contentType), 'application/json')) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);
        if (!is_array($decoded)) {
            throw new RuntimeException('无效的 JSON 请求。');
        }
        $input = $decoded;
    } else {
        $input = $_POST;
    }

    $ordersToken = trim((string) ($input['orders_token'] ?? ''));
    $incomeToken = trim((string) ($input['income_token'] ?? ''));
    if ($ordersToken === '' || $incomeToken === '') {
        throw new RuntimeException('缺少文件 token（请先上传并检查文件）。');
    }

    $ordersPath = find_upload_by_token($ordersToken);
    $incomePath = find_upload_by_token($incomeToken);

    $ordersSheet = isset($input['orders_sheet']) ? trim((string) $input['orders_sheet']) : null;
    $incomeSheet = isset($input['income_sheet']) ? trim((string) $input['income_sheet']) : null;
    if ($ordersSheet === '') {
        $ordersSheet = null;
    }
    if ($incomeSheet === '') {
        $incomeSheet = null;
    }

    $ordersIdCol = strtoupper(trim((string) ($input['orders_id_col'] ?? 'A')));
    $ordersStatusCol = strtoupper(trim((string) ($input['orders_status_col'] ?? 'B')));
    $incomeIdCol = strtoupper(trim((string) ($input['income_id_col'] ?? 'B')));

    $ordersHeaderRow = max(1, (int) ($input['orders_header_row'] ?? 1));
    $incomeHeaderRow = max(1, (int) ($input['income_header_row'] ?? 1));

    $result = OrderComparer::compare(
        $ordersPath,
        $ordersSheet,
        $ordersIdCol,
        $ordersStatusCol,
        $ordersHeaderRow,
        $incomePath,
        $incomeSheet,
        $incomeIdCol,
        $incomeHeaderRow,
        __DIR__ . '/../outputs'
    );

    json_response([
        'ok' => true,
        'total' => $result['total'],
        'matched' => $result['matched'],
        'missing' => $result['missing'],
        'output_name' => $result['output_name'],
        'download_url' => 'api/download.php?file=' . rawurlencode($result['output_name']),
        'preview' => $result['preview'],
    ]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 400);
}

/**
 * Locate an uploaded file by token prefix.
 */
function find_upload_by_token(string $token): string
{
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
        throw new RuntimeException('无效的文件 token。');
    }

    $dir = __DIR__ . '/../uploads';
    $matches = glob($dir . DIRECTORY_SEPARATOR . $token . '_*') ?: [];
    $files = array_values(array_filter($matches, 'is_file'));
    if ($files === []) {
        throw new RuntimeException('找不到上传文件，请重新上传。');
    }

    return $files[0];
}
