<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CdnFile;
use App\Services\FileStore;
use App\Services\LogReader;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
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
        $charts = null;

        try {
            $stats = [
                'count' => CdnFile::query()->whereNull('deleted_at')->count(),
                'size' => (int) CdnFile::query()->whereNull('deleted_at')->sum('size'),
                'today' => CdnFile::query()->whereNull('deleted_at')->where('updated_at', '>=', today())->count(),
                'deleted' => CdnFile::query()->whereNotNull('deleted_at')->count(),
                'deleted_size' => (int) CdnFile::query()->whereNotNull('deleted_at')->sum('size'),
            ];
            $recent = CdnFile::query()->latest('updated_at')->limit(15)->get();
            $charts = [
                'day' => $this->chartData('day', 30, 7),
                'month' => $this->chartData('month', 12, 3),
            ];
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
            'charts' => $charts,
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

    /**
     * Số file ghi nhận (theo created_at, gồm cả file web chính đã xoá) theo ngày / tháng.
     * Kèm trung bình động $avgWindow kỳ (tính cả các kỳ trước khoảng hiển thị để điểm đầu đúng).
     *
     * @return array<int, array{label: string, count: int, size: int, avg: float}>
     */
    private function chartData(string $unit, int $periods, int $avgWindow): array
    {
        $now = CarbonImmutable::now();
        $isDay = $unit === 'day';
        $first = $isDay
            ? $now->startOfDay()->subDays($periods + $avgWindow - 2)
            : $now->startOfMonth()->subMonths($periods + $avgWindow - 2);

        $driver = DB::connection()->getDriverName();
        $key = match (true) {
            $driver === 'sqlite' => $isDay ? "strftime('%Y-%m-%d', created_at)" : "strftime('%Y-%m', created_at)",
            $driver === 'pgsql' => $isDay ? "to_char(created_at, 'YYYY-MM-DD')" : "to_char(created_at, 'YYYY-MM')",
            default => $isDay ? "DATE_FORMAT(created_at, '%Y-%m-%d')" : "DATE_FORMAT(created_at, '%Y-%m')",
        };

        $rows = CdnFile::query()
            ->where('created_at', '>=', $first)
            ->selectRaw("{$key} as k, COUNT(*) as c, COALESCE(SUM(size), 0) as s")
            ->groupBy('k')
            ->get()
            ->keyBy('k');

        $all = [];
        for ($i = 0, $total = $periods + $avgWindow - 1; $i < $total; $i++) {
            $date = $isDay ? $first->addDays($i) : $first->addMonths($i);
            $row = $rows->get($date->format($isDay ? 'Y-m-d' : 'Y-m'));
            $all[] = [
                'label' => $date->format($isDay ? 'd/m' : 'm/Y'),
                'full' => $date->format($isDay ? 'd/m/Y' : 'm/Y'),
                'count' => (int) ($row->c ?? 0),
                'size' => (int) ($row->s ?? 0),
            ];
        }

        $result = [];
        for ($i = $avgWindow - 1; $i < count($all); $i++) {
            $window = array_slice($all, $i - $avgWindow + 1, $avgWindow);
            $result[] = $all[$i] + ['avg' => round(array_sum(array_column($window, 'count')) / $avgWindow, 1)];
        }

        return $result;
    }
}
