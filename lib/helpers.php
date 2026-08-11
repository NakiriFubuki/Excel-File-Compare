<?php

declare(strict_types=1);

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function ensure_dirs(): void
{
    foreach ([__DIR__ . '/../uploads', __DIR__ . '/../outputs'] as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }
}

function safe_filename(string $name): string
{
    $name = basename($name);
    $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?? 'file';
    return $name === '' ? 'file' : $name;
}

function column_letter_to_index(string $letter): int
{
    $letter = strtoupper(trim($letter));
    if (!preg_match('/^[A-Z]+$/', $letter)) {
        throw new InvalidArgumentException("Invalid column letter: {$letter}");
    }

    $index = 0;
    $len = strlen($letter);
    for ($i = 0; $i < $len; $i++) {
        $index = $index * 26 + (ord($letter[$i]) - 64);
    }

    return $index - 1;
}

function column_index_to_letter(int $index): string
{
    if ($index < 0) {
        throw new InvalidArgumentException('Column index must be >= 0');
    }

    $letter = '';
    $n = $index + 1;
    while ($n > 0) {
        $n--;
        $letter = chr(65 + ($n % 26)) . $letter;
        $n = intdiv($n, 26);
    }

    return $letter;
}

function cell_ref_column(string $ref): string
{
    if (!preg_match('/^([A-Z]+)/i', $ref, $m)) {
        return '';
    }
    return strtoupper($m[1]);
}

function normalize_order_id(string $value): string
{
    $value = trim($value);
    if (preg_match('/^\d+\.0+$/', $value)) {
        $value = preg_replace('/\.0+$/', '', $value) ?? $value;
    }
    return $value;
}

function cleanup_old_files(string $dir, int $maxAgeSeconds = 86400): void
{
    if (!is_dir($dir)) {
        return;
    }

    $now = time();
    foreach (scandir($dir) ?: [] as $file) {
        if ($file === '.' || $file === '..' || $file === '.htaccess') {
            continue;
        }
        $path = $dir . DIRECTORY_SEPARATOR . $file;
        if (is_file($path) && ($now - filemtime($path)) > $maxAgeSeconds) {
            @unlink($path);
        }
    }
}
