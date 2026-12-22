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
    private const PER_PAGE_OPTIONS = [10, 20, 50, 100, 200];

    private const PER_PAGE_DEFAULT = 10;

    /** Danh sách file trong bảng cdn_files: /admin/file-list?status=all|active|deleted&q=tên file hoặc table_id */
    public function __invoke(Request $request, FileStore $store): View
    {
        $q = trim((string) $request->query('q', ''));
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE_OPTIONS, true) ? (int) $request->query('per_page') : self::PER_PAGE_DEFAULT;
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
                ->when($status === 'active', fn ($query) => $query->whereNull('deleted_at'))
                ->when($status === 'deleted', fn ($query) => $query->whereNotNull('deleted_at'))
                ->when($q !== '', function ($query) use ($q) {
                    // tìm theo tên file / đường dẫn, nếu nhập số thì tìm cả theo table_id
                    $like = '%'.addcslashes($q, '%_\\').'%';
                    $query->where(function ($sub) use ($q, $like) {
                        $sub->where('path', 'like', $like)->orWhere('original_name', 'like', $like);
                        if (ctype_digit($q)) {
                            $sub->orWhere('table_id', (int) $q);
                        }
                    });
                })
                ->latest('updated_at')
                ->orderByDesc('id')
                ->paginate($perPage)
                ->withQueryString();
        } catch (Throwable $e) {
            $dbError = $e->getMessage();
        }

        return view('admin.file-list', [
            'status' => $status,
            'q' => $q,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'perPageDefault' => self::PER_PAGE_DEFAULT,
            'files' => $files,
            'counts' => $counts,
            'dbError' => $dbError,
            'store' => $store,
        ]);
    }
}
