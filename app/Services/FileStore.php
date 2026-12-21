<?php

namespace App\Services;

use App\Models\CdnFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Thao tác file trên ổ đĩa CDN. Mọi đường dẫn nhận vào đều là đường dẫn
 * tương đối đã được kiểm tra bằng App\Support\CdnPath.
 */
class FileStore
{
    public function root(): string
    {
        return config('cdn.root');
    }

    public function absolute(string $path): string
    {
        return $this->root().'/'.$path;
    }

    public function url(string $path): string
    {
        return config('cdn.url').'/'.implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    public function exists(string $path): bool
    {
        return is_file($this->absolute($path));
    }

    public function isDir(string $path): bool
    {
        return is_dir($this->absolute($path));
    }

    /** @return array<string, mixed> */
    public function info(string $path): array
    {
        $abs = $this->absolute($path);

        if (! is_file($abs)) {
            return ['path' => $path, 'exists' => false];
        }

        clearstatcache(true, $abs);

        return [
            'path' => $path,
            'exists' => true,
            'name' => basename($path),
            'size' => filesize($abs),
            'mime' => File::mimeType($abs) ?: null,
            'modified_at' => date('c', filemtime($abs)),
            'url' => $this->url($path),
        ];
    }

    /**
     * Lưu file upload (multipart) đúng đường dẫn + tên.
     *
     * @param  array{table_name?: string|null, table_id?: int|null}  $source  record nguồn bên web chính
     */
    public function storeUploaded(UploadedFile $file, string $path, bool $overwrite, ?string $by = null, array $source = []): array
    {
        $this->prepareTarget($path, $overwrite);
        $file->move(dirname($this->absolute($path)), basename($path));

        return $this->finalize($path, $file->getClientOriginalName(), $by, $source);
    }

    /** Lưu nội dung nhị phân (vd: ảnh base64 từ web chính). */
    public function storeContent(string $content, string $path, bool $overwrite, ?string $by = null, array $source = []): array
    {
        $this->prepareTarget($path, $overwrite);

        if (file_put_contents($this->absolute($path), $content, LOCK_EX) === false) {
            throw new RuntimeException("Không ghi được file {$path}.");
        }

        return $this->finalize($path, basename($path), $by, $source);
    }

    /** Chuyển một file tạm trên server (vd: file ghép từ các chunk) vào đúng chỗ. */
    public function storeFromLocal(string $localFile, string $path, bool $overwrite, ?string $originalName = null, ?string $by = null, array $source = []): array
    {
        $this->prepareTarget($path, $overwrite);
        $this->moveFile($localFile, $this->absolute($path));

        return $this->finalize($path, $originalName ?? basename($path), $by, $source);
    }

    /*
    |--------------------------------------------------------------------------
    | CDN LUÔN GIỮ FILE: không có thao tác nào xoá file thật của người dùng,
    | "xoá" chỉ ghi cdn_files.deleted_at.
    | Riêng upload trùng đường dẫn + tên file thì ghi đè trực tiếp.
    |--------------------------------------------------------------------------
    */

    /** Xoá mềm 1 file: chỉ ghi deleted_at, file thật vẫn giữ. */
    public function delete(string $path): bool
    {
        return $this->markDeleted($path);
    }

    /** Xoá mềm cả thư mục: ghi deleted_at cho mọi file bên trong, file thật vẫn giữ. Trả về số file. */
    public function deleteDirectory(string $dir): int
    {
        if (! $this->isDir($dir)) {
            return 0;
        }

        $count = 0;
        foreach ($this->list($dir, true)['files'] as $file) {
            if ($this->markDeleted($file['path'])) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * "Di chuyển" = copy sang đường dẫn mới + xoá mềm đường dẫn cũ.
     * File ở đường dẫn cũ vẫn giữ trên ổ đĩa (link cũ vẫn mở được).
     */
    public function move(string $from, string $to, bool $overwrite): array
    {
        $this->assertSource($from);

        $record = $this->safely(fn () => CdnFile::query()->where('path_hash', CdnFile::hashPath($from))->first());

        $this->prepareTarget($to, $overwrite);
        if (! @copy($this->absolute($from), $this->absolute($to))) {
            throw new RuntimeException("Không copy được {$from} sang {$to}.");
        }

        $info = $this->finalize($to, $record?->original_name ?? basename($to), $record?->uploaded_by, [
            'table_name' => $record?->table_name,
            'table_id' => $record?->table_id,
        ]);

        $this->markDeleted($from);

        return $info;
    }

    public function copy(string $from, string $to, bool $overwrite, ?string $by = null): array
    {
        $this->assertSource($from);
        $this->prepareTarget($to, $overwrite);

        if (! @copy($this->absolute($from), $this->absolute($to))) {
            throw new RuntimeException("Không copy được {$from} sang {$to}.");
        }

        return $this->finalize($to, basename($to), $by);
    }

    /** @return array{files: array<int, array<string, mixed>>, dirs: array<int, string>} */
    public function list(string $dir, bool $recursive): array
    {
        $abs = $this->absolute($dir);

        if (! is_dir($abs)) {
            return ['files' => [], 'dirs' => []];
        }

        $files = $recursive ? File::allFiles($abs, true) : File::files($abs, true);

        $items = [];
        foreach ($files as $file) {
            $path = $dir.'/'.str_replace('\\', '/', $file->getRelativePathname());
            $items[] = [
                'path' => $path,
                'name' => $file->getFilename(),
                'size' => $file->getSize(),
                'modified_at' => date('c', $file->getMTime()),
                'url' => $this->url($path),
            ];
        }

        usort($items, fn ($a, $b) => strcmp($a['path'], $b['path']));

        $dirs = $recursive ? [] : array_map(
            fn ($d) => $dir.'/'.basename($d),
            File::directories($abs)
        );
        sort($dirs);

        return ['files' => $items, 'dirs' => $dirs];
    }

    /** Ghi/ cập nhật bản ghi trong bảng cdn_files (bỏ qua nếu DB lỗi). */
    public function record(string $path, ?string $originalName, ?string $by, array $source = []): void
    {
        $abs = $this->absolute($path);

        // Chỉ ghi nguồn khi có gửi lên, không gửi thì giữ nguyên giá trị cũ
        $sourceData = array_filter([
            'table_name' => isset($source['table_name']) ? mb_substr((string) $source['table_name'], 0, 191) : null,
            'table_id' => isset($source['table_id']) ? (int) $source['table_id'] : null,
        ], fn ($v) => $v !== null && $v !== '');

        $this->safely(fn () => CdnFile::query()->updateOrCreate(
            ['path_hash' => CdnFile::hashPath($path)],
            $sourceData + [
                'path' => $path,
                'size' => (int) @filesize($abs),
                'mime' => File::mimeType($abs) ?: null,
                'original_name' => $originalName !== null ? mb_substr($originalName, 0, 255) : null,
                'uploaded_by' => $by !== null ? mb_substr($by, 0, 100) : null,
                // upload lại đúng đường dẫn => file đang dùng trở lại
                'deleted_at' => null,
            ]
        ));
    }

    /**
     * Web chính đã xoá file: ghi deleted_at trong cdn_files, KHÔNG xoá file thật.
     * Chưa có bản ghi (vd file copy tay) mà file có trên ổ đĩa thì tạo bản ghi có deleted_at.
     *
     * @return bool false nếu không tìm thấy cả bản ghi lẫn file
     */
    public function markDeleted(string $path): bool
    {
        $record = CdnFile::query()->where('path_hash', CdnFile::hashPath($path))->first();

        if ($record) {
            $record->update(['deleted_at' => $record->deleted_at ?? now()]);

            return true;
        }

        if (! $this->exists($path)) {
            return false;
        }

        $abs = $this->absolute($path);
        CdnFile::query()->create([
            'path_hash' => CdnFile::hashPath($path),
            'path' => $path,
            'size' => (int) filesize($abs),
            'mime' => File::mimeType($abs) ?: null,
            'deleted_at' => now(),
        ]);

        return true;
    }

    /** Đánh dấu bản ghi đã xoá (không xoá dòng trong DB). */
    public function forget(string $path): void
    {
        $this->safely(fn () => CdnFile::query()->where('path_hash', CdnFile::hashPath($path))->whereNull('deleted_at')->update(['deleted_at' => now()]));
    }

    public function ensureDirectory(string $absDir): void
    {
        if (! is_dir($absDir) && ! @mkdir($absDir, config('cdn.dir_permission'), true) && ! is_dir($absDir)) {
            throw new RuntimeException('Không tạo được thư mục lưu file.');
        }
    }

    private function prepareTarget(string $path, bool $overwrite): void
    {
        $abs = $this->absolute($path);

        if (is_dir($abs)) {
            throw ValidationException::withMessages(['path' => "{$path} đang là một thư mục."]);
        }

        if (! $overwrite && is_file($abs)) {
            throw ValidationException::withMessages(['path' => "File {$path} đã tồn tại."]);
        }

        $this->ensureDirectory(dirname($abs));
    }

    private function assertSource(string $path): void
    {
        if (! $this->exists($path)) {
            throw ValidationException::withMessages(['from' => "Không tìm thấy file {$path}."]);
        }
    }

    private function moveFile(string $fromAbs, string $toAbs): void
    {
        if (@rename($fromAbs, $toAbs)) {
            return;
        }

        // Khác phân vùng ổ đĩa thì rename lỗi -> copy rồi xóa
        if (! @copy($fromAbs, $toAbs)) {
            throw new RuntimeException('Không di chuyển được file.');
        }

        @unlink($fromAbs);
    }

    private function finalize(string $path, ?string $originalName, ?string $by, array $source = []): array
    {
        @chmod($this->absolute($path), config('cdn.file_permission'));
        $this->record($path, $originalName, $by, $source);

        return $this->info($path);
    }

    private function safely(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
