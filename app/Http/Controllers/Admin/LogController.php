<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LogReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LogController extends Controller
{
    private const PER_PAGE = 50;

    public function __construct(private LogReader $logs) {}

    /** /admin/logs?file=laravel-2026-12-21.log&level=error&q=... */
    public function index(Request $request): View
    {
        $files = $this->logs->files();
        $file = $request->query('file') ?: ($files[0]['name'] ?? null);
        $path = $this->logs->path($file);

        $level = in_array($request->query('level'), LogReader::LEVELS, true) ? $request->query('level') : null;
        $q = trim((string) $request->query('q', ''));

        $entries = [];
        $counts = array_fill_keys(LogReader::LEVELS, 0);
        $truncated = false;

        if ($path) {
            $data = $this->logs->entries($path);
            $entries = $data['entries'];
            $counts = $data['counts'];
            $truncated = $data['truncated'];
        }

        if ($level) {
            $entries = array_values(array_filter($entries, fn ($e) => $e['level'] === $level));
        }

        if ($q !== '') {
            $entries = array_values(array_filter($entries, fn ($e) => mb_stripos($e['message'].' '.$e['stack'], $q) !== false));
        }

        $page = max(1, (int) $request->query('page', 1));
        $paginator = new LengthAwarePaginator(
            array_slice($entries, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            count($entries),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.logs', [
            'files' => $files,
            'file' => $path ? $file : null,
            'entries' => $paginator,
            'counts' => $counts,
            'level' => $level,
            'levels' => LogReader::LEVELS,
            'q' => $q,
            'truncated' => $truncated,
            'maxRead' => LogReader::MAX_READ_BYTES,
        ]);
    }

    public function download(Request $request): BinaryFileResponse
    {
        $path = $this->logs->path($request->query('file'));
        abort_unless($path, 404);

        return response()->download($path);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $file = (string) $request->input('file');
        $path = $this->logs->path($file);

        if (! $path) {
            return redirect()->route('admin.logs')->with('error', 'Không tìm thấy file log.');
        }

        @unlink($path);

        return redirect()->route('admin.logs')->with('success', "Đã xóa {$file}.");
    }
}
