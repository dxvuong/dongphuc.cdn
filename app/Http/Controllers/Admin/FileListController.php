<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CdnFile;
use App\Services\FileStore;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class FileListController extends Controller
{
    private const PER_PAGE = 50;

    /** Danh sách file trong bảng cdn_files: /admin/file-list?status=all|active|deleted */
    public function __invoke(Request $request, FileStore $store): View
    {
        $status = in_array($request->query('status'), ['active', 'deleted'], true) ? $request->query('status') : 'all';

        $files = null;
        $counts = null;
        $dbError = null;

        try {
            $counts = [
                'active' => CdnFile::query()->whereNull('deleted_at')->count(),
                'deleted' => CdnFile::query()->whereNotNull('deleted_at')->count(),
            ];

            $files = CdnFile::query()
                ->when($status === 'active', fn ($q) => $q->whereNull('deleted_at'))
                ->when($status === 'deleted', fn ($q) => $q->whereNotNull('deleted_at'))
                ->latest('updated_at')
                ->orderByDesc('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString();
        } catch (Throwable $e) {
            $dbError = $e->getMessage();
        }

        return view('admin.file-list', [
            'status' => $status,
            'files' => $files,
            'counts' => $counts,
            'dbError' => $dbError,
            'store' => $store,
        ]);
    }
}
