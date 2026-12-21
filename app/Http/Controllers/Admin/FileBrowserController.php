<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CdnFile;
use App\Services\FileStore;
use App\Support\CdnPath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class FileBrowserController extends Controller
{
    private const PER_PAGE = 100;

    private const IMAGE_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'];

    public function __construct(private FileStore $store) {}

    /** Duyệt thư mục: /admin/files?dir=images/donhang&q=&sort=name|new */
    public function index(Request $request): View|RedirectResponse
    {
        $rawDir = (string) $request->query('dir', '');

        if (CdnPath::normalize($rawDir) === '') {
            return view('admin.files.root', [
                'dirs' => collect(config('cdn.allowed_dirs'))->map(fn ($d) => [
                    'name' => $d,
                    'exists' => $this->store->isDir($d),
                    'count' => $this->store->isDir($d) ? $this->countChildren($this->store->absolute($d)) : 0,
                ]),
            ]);
        }

        try {
            $dir = CdnPath::dir($rawDir);
        } catch (ValidationException $e) {
            return redirect()->route('admin.files')->with('error', $e->getMessage());
        }

        if (! $this->store->isDir($dir)) {
            return redirect()->route('admin.files', ['dir' => dirname($dir) === '.' ? '' : dirname($dir)])
                ->with('error', "Không tìm thấy thư mục {$dir}.");
        }

        $q = trim((string) $request->query('q', ''));
        $sort = $request->query('sort') === 'new' ? 'new' : 'name';
        $abs = $this->store->absolute($dir);

        $dirs = [];
        $files = [];
        foreach (scandir($abs) ?: [] as $name) {
            if ($name === '.' || $name === '..' || str_starts_with($name, '.')) {
                continue;
            }
            if ($q !== '' && mb_stripos($name, $q) === false) {
                continue;
            }
            is_dir($abs.'/'.$name) ? $dirs[] = $name : $files[] = $name;
        }

        if ($sort === 'new') {
            $mtime = fn ($n) => @filemtime($abs.'/'.$n) ?: 0;
            usort($dirs, fn ($a, $b) => $mtime($b) <=> $mtime($a));
            usort($files, fn ($a, $b) => $mtime($b) <=> $mtime($a));
        } else {
            natcasesort($dirs);
            natcasesort($files);
        }

        $all = array_merge(
            array_map(fn ($n) => ['type' => 'dir', 'name' => $n], array_values($dirs)),
            array_map(fn ($n) => ['type' => 'file', 'name' => $n], array_values($files)),
        );

        $page = max(1, (int) $request->query('page', 1));
        $items = array_slice($all, ($page - 1) * self::PER_PAGE, self::PER_PAGE);

        // Chỉ đọc thông tin chi tiết cho các mục trong trang hiện tại
        $items = array_map(function ($item) use ($dir, $abs) {
            $path = $dir.'/'.$item['name'];
            $full = $abs.'/'.$item['name'];
            $item['path'] = $path;
            $item['modified'] = @filemtime($full) ?: null;

            if ($item['type'] === 'file') {
                $ext = strtolower(pathinfo($item['name'], PATHINFO_EXTENSION));
                $item['size'] = @filesize($full) ?: 0;
                $item['ext'] = $ext;
                $item['is_image'] = in_array($ext, self::IMAGE_EXT, true);
                $item['url'] = $this->store->url($path);
            }

            return $item;
        }, $items);

        $paginator = new LengthAwarePaginator($items, count($all), self::PER_PAGE, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        return view('admin.files.index', [
            'dir' => $dir,
            'breadcrumbs' => $this->breadcrumbs($dir),
            'parent' => str_contains($dir, '/') ? dirname($dir) : '',
            'items' => $paginator,
            'dirCount' => count($dirs),
            'fileCount' => count($files),
            'q' => $q,
            'sort' => $sort,
        ]);
    }

    /** Tìm file theo tên/đường dẫn trong bảng cdn_files */
    public function search(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $results = null;
        $dbError = null;

        if ($q !== '') {
            try {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $results = CdnFile::query()
                    ->where(function ($query) use ($q, $like) {
                        $query->where('path', 'like', $like)->orWhere('table_name', 'like', $like);
                        if (ctype_digit($q)) {
                            $query->orWhere('table_id', (int) $q);
                        }
                    })
                    ->latest('updated_at')
                    ->paginate(50)
                    ->withQueryString();
            } catch (Throwable $e) {
                $dbError = $e->getMessage();
            }
        }

        return view('admin.files.search', ['q' => $q, 'results' => $results, 'dbError' => $dbError, 'store' => $this->store]);
    }

    public function download(Request $request): BinaryFileResponse
    {
        try {
            $path = CdnPath::file($request->query('path'));
        } catch (ValidationException) {
            abort(404);
        }

        abort_unless($this->store->exists($path), 404);

        return response()->download($this->store->absolute($path));
    }

    private function countChildren(string $abs): int
    {
        return max(0, count(scandir($abs) ?: []) - 2);
    }

    /** @return array<int, array{name: string, path: string}> */
    private function breadcrumbs(string $dir): array
    {
        $crumbs = [];
        $path = '';

        foreach (explode('/', $dir) as $segment) {
            $path = $path === '' ? $segment : $path.'/'.$segment;
            $crumbs[] = ['name' => $segment, 'path' => $path];
        }

        return $crumbs;
    }
}
