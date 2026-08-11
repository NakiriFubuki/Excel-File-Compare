<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/SpreadsheetReader.php';

ini_set('memory_limit', '512M');
set_time_limit(180);

ensure_dirs();
cleanup_old_files(__DIR__ . '/../uploads');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => '需要 POST 请求'], 405);
}

try {
    if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
        throw new RuntimeException('请上传文件。');
    }

    $file = $_FILES['file'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('上传失败，错误码：' . (int) ($file['error'] ?? 0));
    }

    $original = safe_filename((string) ($file['name'] ?? 'upload.xlsx'));
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!in_array($ext, ['xlsx', 'csv'], true)) {
        throw new RuntimeException('只支持 .xlsx 和 .csv 文件。');
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        throw new RuntimeException('无效的上传文件。');
    }

    $token = bin2hex(random_bytes(16));
    $storedName = $token . '_' . $original;
    $dest = __DIR__ . '/../uploads/' . $storedName;
    if (!move_uploaded_file($tmpPath, $dest)) {
        throw new RuntimeException('保存上传文件失败。');
    }

    $sheet = isset($_POST['sheet']) ? trim((string) $_POST['sheet']) : null;
    if ($sheet === '') {
        $sheet = null;
    }

    $headerRow = isset($_POST['header_row']) ? (int) $_POST['header_row'] : 1;
    if ($headerRow < 1) {
        $headerRow = 1;
    }

    $previewRows = isset($_POST['preview_rows']) ? (int) $_POST['preview_rows'] : 5;
    if ($previewRows < 0) {
        $previewRows = 0;
    }
    if ($previewRows > 20) {
        $previewRows = 20;
    }

    $reader = new SpreadsheetReader($dest);
    $info = $reader->inspect($sheet, $headerRow, $previewRows);

    json_response([
        'ok' => true,
        'token' => $token,
        'file_name' => $original,
        'stored_name' => $storedName,
        'sheet' => $info['sheet'],
        'sheets' => $info['sheets'],
        'headers' => $info['headers'],
        'preview_rows' => $info['preview_rows'],
        'max_column' => $info['max_column'],
        'header_row' => $headerRow,
    ]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 400);
}
