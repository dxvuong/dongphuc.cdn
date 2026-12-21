<?php

namespace App\Console\Commands;

use App\Models\CdnFile;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\Finder;

#[Signature('cdn:index {dir? : Chỉ quét thư mục này, vd images/donhang} {--prune : Đánh dấu deleted_at cho bản ghi của file không còn trên ổ đĩa}')]
#[Description('Quét file trên ổ đĩa và ghi vào bảng cdn_files (dùng sau khi copy file cũ từ web chính sang)')]
class CdnIndex extends Command
{
    public function handle(): int
    {
        $root = config('cdn.root');
        $dirs = $this->argument('dir') ? [trim($this->argument('dir'), '/')] : config('cdn.allowed_dirs');
        $zipDir = config('cdn.zip_dir');
        $total = 0;
        $batch = [];
        $now = now();

        foreach ($dirs as $dir) {
            if (! is_dir("$root/$dir")) {
                continue;
            }

            $finder = (new Finder)->files()->in("$root/$dir")->ignoreDotFiles(true);

            foreach ($finder as $file) {
                $path = $dir.'/'.str_replace('\\', '/', $file->getRelativePathname());

                if (str_starts_with($path, $zipDir.'/')) {
                    continue;
                }

                $batch[] = [
                    'path_hash' => CdnFile::hashPath($path),
                    'path' => $path,
                    'size' => $file->getSize(),
                    'mime' => File::mimeType($file->getPathname()) ?: null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($batch) >= 500) {
                    $total += $this->flush($batch);
                }
            }
        }

        $total += $this->flush($batch);
        $this->info("Đã ghi {$total} file vào cdn_files.");

        if ($this->option('prune')) {
            $removed = 0;
            CdnFile::query()->whereNull('deleted_at')->select(['id', 'path'])->chunkById(1000, function ($rows) use ($root, &$removed) {
                $missing = $rows->filter(fn ($r) => ! is_file($root.'/'.$r->path))->pluck('id');
                if ($missing->isNotEmpty()) {
                    $removed += CdnFile::query()->whereIn('id', $missing)->update(['deleted_at' => now()]);
                }
            });
            $this->info("Đã đánh dấu deleted_at cho {$removed} bản ghi của file không còn trên ổ đĩa (không xoá dòng trong DB).");
        }

        return self::SUCCESS;
    }

    private function flush(array &$batch): int
    {
        if ($batch === []) {
            return 0;
        }

        CdnFile::query()->upsert($batch, ['path_hash'], ['path', 'size', 'mime', 'updated_at']);
        $count = count($batch);
        $batch = [];

        return $count;
    }
}
