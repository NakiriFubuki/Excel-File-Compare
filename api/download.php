<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/helpers.php';

ensure_dirs();
cleanup_old_files(__DIR__ . '/../outputs');

$file = isset($_GET['file']) ? (string) $_GET['file'] : '';
$file = safe_filename($file);

if ($file === '' || $file === 'file' || !preg_match('/^compare_result_[A-Za-z0-9._-]+\.xlsx$/', $file)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo '无效的文件名。';
    exit;
}

$path = realpath(__DIR__ . '/../outputs/' . $file);
$outputsDir = realpath(__DIR__ . '/../outputs');

if (
    $path === false
    || $outputsDir === false
    || !str_starts_with($path, $outputsDir . DIRECTORY_SEPARATOR)
    || !is_file($path)
) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo '文件不存在或已过期。';
    exit;
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $file . '"');
header('Content-Length: ' . (string) filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

readfile($path);
exit;
