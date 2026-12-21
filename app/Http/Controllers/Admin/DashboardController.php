<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CdnFile;
use App\Services\FileStore;
use App\Services\LogReader;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    public function __invoke(FileStore $store, LogReader $logs): View
    {
        $root = $store->root();

        $stats = null;
        $recent = collect();
        $dbError = null;

        try {
            $stats = [
                'count' => CdnFile::query()->where('del', 0)->count(),
                'size' => (int) CdnFile::query()->where('del', 0)->sum('size'),
                'today' => CdnFile::query()->where('del', 0)->where('updated_at', '>=', today())->count(),
                'deleted' => CdnFile::query()->where('del', 1)->count(),
                'deleted_size' => (int) CdnFile::query()->where('del', 1)->sum('size'),
            ];
            $recent = CdnFile::query()->latest('updated_at')->limit(15)->get();
        } catch (Throwable $e) {
            $dbError = $e->getMessage();
        }

        $dirs = collect(config('cdn.allowed_dirs'))->map(fn ($dir) => [
            'name' => $dir,
            'exists' => is_dir($root.'/'.$dir),
        ]);

        return view('admin.dashboard', [
            'diskFree' => @disk_free_space($root) ?: null,
            'diskTotal' => @disk_total_space($root) ?: null,
            'stats' => $stats,
            'recent' => $recent,
            'dbError' => $dbError,
            'dirs' => $dirs,
            'logFiles' => array_slice($logs->files(), 0, 5),
            'store' => $store,
            'php' => [
                'version' => PHP_VERSION,
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
                'max_execution_time' => ini_get('max_execution_time'),
                'memory_limit' => ini_get('memory_limit'),
                'zip' => class_exists(\ZipArchive::class),
            ],
        ]);
    }
}
