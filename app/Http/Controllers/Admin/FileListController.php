<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CdnFile;
use App\Services\FileStore;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class FileListController extends Controller
{
    private const PER_PAGE_OPTIONS = [10, 20, 50, 100, 200];

    private const PER_PAGE_DEFAULT = 10;

    /** Danh sách file trong bảng cdn_files: /admin/file-list?status=all|active|deleted&q=tên file hoặc table_id&tu_ngay=Y-m-d&den_ngay=Y-m-d */
    public function __invoke(Request $request, FileStore $store): View
    {
        $q = trim((string) $request->query('q', ''));
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE_OPTIONS, true) ? (int) $request->query('per_page') : self::PER_PAGE_DEFAULT;
        $status = in_array($request->query('status'), ['active', 'deleted'], true) ? $request->query('status') : 'all';
        // mặc định (chưa gửi tu_ngay / den_ngay): từ 1 tháng trước đến hôm nay
        // gửi lên rỗng (người dùng xoá trắng ô ngày) thì không lọc theo ngày
        $macDinhNgay = ! $request->has('tu_ngay') && ! $request->has('den_ngay');
        $tuNgay = $macDinhNgay ? CarbonImmutable::today()->subMonthNoOverflow() : $this->ngay($request->query('tu_ngay'));
        $denNgay = $macDinhNgay ? CarbonImmutable::today() : $this->ngay($request->query('den_ngay'));
        if ($tuNgay && $denNgay && $tuNgay->gt($denNgay)) {
            [$tuNgay, $denNgay] = [$denNgay, $tuNgay];
        }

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
                // lọc theo cột Thời gian (updated_at), tính trọn ngày
                ->when($tuNgay, fn ($query) => $query->where('updated_at', '>=', $tuNgay->startOfDay()))
                ->when($denNgay, fn ($query) => $query->where('updated_at', '<', $denNgay->addDay()->startOfDay()))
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
            'tuNgay' => $tuNgay?->format('Y-m-d'),
            'denNgay' => $denNgay?->format('Y-m-d'),
            'macDinhNgay' => $macDinhNgay,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'perPageDefault' => self::PER_PAGE_DEFAULT,
            'files' => $files,
            'counts' => $counts,
            'dbError' => $dbError,
            'store' => $store,
        ]);
    }

    /** Ngày dạng Y-m-d từ input type=date, sai định dạng thì bỏ qua */
    private function ngay(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }
}
