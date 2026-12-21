<?php

namespace App\Services;

/**
 * Đọc file log của Laravel trong storage/logs.
 */
class LogReader
{
    /** Chỉ đọc tối đa phần cuối của file log để không tốn RAM */
    public const MAX_READ_BYTES = 10 * 1024 * 1024;

    public const LEVELS = ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

    public function directory(): string
    {
        return storage_path('logs');
    }

    /** @return array<int, array{name: string, size: int, modified: int}> */
    public function files(): array
    {
        $files = [];

        foreach (glob($this->directory().'/*.log') ?: [] as $path) {
            $files[] = ['name' => basename($path), 'size' => filesize($path), 'modified' => filemtime($path)];
        }

        usort($files, fn ($a, $b) => $b['modified'] <=> $a['modified']);

        return $files;
    }

    /** Trả về đường dẫn tuyệt đối nếu tên file hợp lệ, ngược lại null. */
    public function path(?string $name): ?string
    {
        if ($name === null || ! preg_match('/^[A-Za-z0-9._\-]+\.log$/', $name)) {
            return null;
        }

        $path = $this->directory().'/'.$name;

        return is_file($path) ? $path : null;
    }

    /**
     * @return array{entries: array<int, array<string, mixed>>, truncated: bool, counts: array<string, int>}
     */
    public function entries(string $path): array
    {
        $size = filesize($path);
        $truncated = $size > self::MAX_READ_BYTES;

        $handle = fopen($path, 'rb');
        if ($truncated) {
            fseek($handle, -self::MAX_READ_BYTES, SEEK_END);
        }
        $content = stream_get_contents($handle);
        fclose($handle);

        $entries = [];
        $current = null;
        $pattern = '/^\[(\d{4}-\d{2}-\d{2}[T ][0-9:.]+(?:[+\-]\d{2}:?\d{2})?)\]\s+([\w\-]+)\.(\w+):\s?(.*)$/';

        foreach (preg_split('/\r\n|\n|\r/', (string) $content) as $line) {
            if (preg_match($pattern, $line, $m)) {
                if ($current !== null) {
                    $entries[] = $current;
                }
                $current = [
                    'date' => $m[1],
                    'env' => $m[2],
                    'level' => strtolower($m[3]),
                    'message' => $m[4],
                    'stack' => '',
                ];
            } elseif ($current !== null) {
                $current['stack'] .= $line."\n";
            }
            // Dòng trước entry đầu tiên (khi đọc giữa chừng file lớn) thì bỏ qua
        }

        if ($current !== null) {
            $entries[] = $current;
        }

        $counts = array_fill_keys(self::LEVELS, 0);
        foreach ($entries as &$entry) {
            $entry['stack'] = rtrim($entry['stack']);
            $counts[$entry['level']] = ($counts[$entry['level']] ?? 0) + 1;
        }
        unset($entry);

        return ['entries' => array_reverse($entries), 'truncated' => $truncated, 'counts' => $counts];
    }
}
