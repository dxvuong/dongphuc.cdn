<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('cdn:cleanup')]
#[Description('Xóa các phần upload dở dang và file zip đã hết hạn')]
class CdnCleanup extends Command
{
    public function handle(): int
    {
        $chunkBefore = time() - config('cdn.chunk_expire_hours') * 3600;
        $chunks = 0;

        $chunkRoot = config('cdn.chunk_dir');

        foreach (is_dir($chunkRoot) ? File::directories($chunkRoot) : [] as $dir) {
            if (filemtime($dir) < $chunkBefore) {
                File::deleteDirectory($dir);
                $chunks++;
            }
        }

        $zipRoot = config('cdn.root').'/'.config('cdn.zip_dir');
        $zipBefore = time() - config('cdn.zip_expire_hours') * 3600;
        $zips = 0;

        if (is_dir($zipRoot)) {
            foreach (File::allFiles($zipRoot, true) as $file) {
                if ($file->getMTime() < $zipBefore) {
                    @unlink($file->getPathname());
                    $zips++;
                }
            }

            // Xóa thư mục rỗng còn lại
            foreach (array_reverse(File::directories($zipRoot)) as $day) {
                foreach (File::directories($day) as $dir) {
                    if (File::isEmptyDirectory($dir)) {
                        @rmdir($dir);
                    }
                }
                if (File::isEmptyDirectory($day)) {
                    @rmdir($day);
                }
            }
        }

        $this->info("Đã xóa {$chunks} upload dở dang, {$zips} file zip hết hạn.");

        return self::SUCCESS;
    }
}
