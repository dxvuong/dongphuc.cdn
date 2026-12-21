<?php

namespace App\Http\Controllers\Api;

use App\Support\CdnPath;
use App\Support\UploadToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class FileController extends ApiController
{
    /** GET /api/ping — kiểm tra kết nối + dung lượng ổ đĩa */
    public function ping(): JsonResponse
    {
        $root = $this->store->root();

        return $this->ok([
            'time' => now()->toIso8601String(),
            'url' => config('cdn.url'),
            'disk_free' => @disk_free_space($root) ?: null,
            'disk_total' => @disk_total_space($root) ?: null,
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
        ]);
    }

    /** GET /api/files/info?path=... */
    public function info(Request $request): JsonResponse
    {
        return $this->ok(['file' => $this->store->info(CdnPath::file($request->query('path')))]);
    }

    /** POST /api/files/exists  paths[]=...  → { "images/a.jpg": true, ... } */
    public function exists(Request $request): JsonResponse
    {
        $request->validate(['paths' => 'required|array|max:1000', 'paths.*' => 'required|string']);

        $result = [];
        foreach ($request->input('paths') as $i => $raw) {
            $path = CdnPath::file($raw, "paths.$i");
            $result[$raw] = $this->store->exists($path);
        }

        return $this->ok(['exists' => $result]);
    }

    /** GET /api/files/list?dir=images/donhang/123&recursive=1 */
    public function list(Request $request): JsonResponse
    {
        $dir = CdnPath::dir($request->query('dir'));

        return $this->ok($this->store->list($dir, $request->boolean('recursive')));
    }

    /** GET /api/files/download?path=...&name=ten-luc-tai.jpg&inline=1 — web chính lấy nội dung file về */
    public function download(Request $request): BinaryFileResponse
    {
        $path = CdnPath::file($request->query('path'));

        if (! $this->store->exists($path)) {
            abort(404, 'Không tìm thấy file.');
        }

        $abs = $this->store->absolute($path);

        return $request->boolean('inline')
            ? response()->file($abs)
            : response()->download($abs, $request->query('name') ?: basename($path));
    }

    /** POST /api/files/delete  path=...  hoặc  paths[]=... */
    public function delete(Request $request): JsonResponse
    {
        $paths = $request->filled('paths') ? (array) $request->input('paths') : [$request->input('path')];

        $checked = [];
        foreach ($paths as $i => $raw) {
            $checked[] = CdnPath::file($raw, "paths.$i");
        }

        $deleted = [];
        foreach ($checked as $path) {
            $deleted[$path] = $this->store->delete($path);
        }

        return $this->ok(['deleted' => $deleted]);
    }

    /**
     * POST /api/files/mark-deleted  path=...  hoặc  paths[]=...
     * Web chính đã xoá file => đánh dấu del = 1 trong cdn_files, KHÔNG xoá file thật.
     * Trả về { "images/a.jpg": true, ... } (false = không tìm thấy bản ghi lẫn file).
     */
    public function markDeleted(Request $request): JsonResponse
    {
        $paths = $request->filled('paths') ? (array) $request->input('paths') : [$request->input('path')];

        $checked = [];
        foreach ($paths as $i => $raw) {
            $checked[] = CdnPath::file($raw, "paths.$i");
        }

        $result = [];
        foreach ($checked as $path) {
            $result[$path] = $this->store->markDeleted($path);
        }

        return $this->ok(['marked' => $result]);
    }

    /** POST /api/files/delete-dir  dir=images/donhang/123 */
    public function deleteDir(Request $request): JsonResponse
    {
        $dir = CdnPath::dir($request->input('dir'));
        $minDepth = config('cdn.delete_dir_min_depth');

        if (CdnPath::depth($dir) < $minDepth) {
            throw ValidationException::withMessages(['dir' => "Chỉ được xóa thư mục sâu từ {$minDepth} cấp trở lên (vd images/donhang/123)."]);
        }

        return $this->ok(['dir' => $dir, 'deleted_files' => $this->store->deleteDirectory($dir)]);
    }

    /** POST /api/files/move  from=...  to=...  overwrite=1 */
    public function move(Request $request): JsonResponse
    {
        $from = CdnPath::file($request->input('from'), 'from');
        $to = CdnPath::file($request->input('to'), 'to');

        return $this->ok(['file' => $this->store->move($from, $to, $request->boolean('overwrite', true))]);
    }

    /** POST /api/files/copy  from=...  to=...  overwrite=1 */
    public function copy(Request $request): JsonResponse
    {
        $from = CdnPath::file($request->input('from'), 'from');
        $to = CdnPath::file($request->input('to'), 'to');

        return $this->ok(['file' => $this->store->copy($from, $to, $request->boolean('overwrite', true), $this->client($request))]);
    }

    /**
     * POST /api/files/zip — nén nhiều file để người dùng tải 1 lần
     * - paths[]=...  (mỗi file đặt ở gốc file zip)  HOẶC  dir=... (giữ cấu trúc thư mục con)
     * - name: tên file zip (vd don-hang-123.zip)
     * Trả về url file zip (tự xóa sau CDN_ZIP_EXPIRE_HOURS giờ).
     */
    public function zip(Request $request): JsonResponse
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Server chưa bật PHP extension zip.');
        }

        $request->validate(['paths' => 'nullable|array|max:5000', 'paths.*' => 'string', 'dir' => 'nullable|string', 'name' => 'nullable|string|max:150']);

        $entries = []; // [absolute => tên trong zip]
        if ($request->filled('dir')) {
            $dir = CdnPath::dir($request->input('dir'));
            foreach ($this->store->list($dir, true)['files'] as $file) {
                $entries[$this->store->absolute($file['path'])] = substr($file['path'], strlen($dir) + 1);
            }
        } else {
            $request->validate(['paths' => 'required']);
            $used = [];
            foreach ($request->input('paths') as $i => $raw) {
                $path = CdnPath::file($raw, "paths.$i");
                if (! $this->store->exists($path)) {
                    continue;
                }
                $entries[$this->store->absolute($path)] = $this->uniqueName(basename($path), $used);
            }
        }

        if ($entries === []) {
            throw ValidationException::withMessages(['paths' => 'Không có file nào để nén.']);
        }

        $name = (string) ($request->input('name') ?: 'files-'.now()->format('YmdHis').'.zip');
        if (! str_ends_with(mb_strtolower($name), '.zip')) {
            $name .= '.zip';
        }

        $zipPath = CdnPath::join(config('cdn.zip_dir').'/'.now()->format('Ymd').'/'.Str::lower(Str::random(16)), $name);
        $zipAbs = $this->store->absolute($zipPath);
        $this->store->ensureDirectory(dirname($zipAbs));

        @set_time_limit(0);
        $zip = new ZipArchive;
        if ($zip->open($zipAbs, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Không tạo được file zip.');
        }
        foreach ($entries as $abs => $entryName) {
            $zip->addFile($abs, $entryName);
        }
        $zip->close();

        return $this->ok(['count' => count($entries), 'file' => $this->store->info($zipPath)], 201);
    }

    /**
     * POST /api/tokens — web chính xin token upload cho trình duyệt
     * - dir: thư mục được phép upload (vd images/donhang/123)
     * - ttl: số giây hiệu lực (mặc định 3600)
     * - overwrite: 1/0
     */
    public function token(Request $request): JsonResponse
    {
        $request->validate(['ttl' => 'nullable|integer|min:60|max:'.config('cdn.token_max_ttl')]);
        $dir = CdnPath::dir($request->input('dir'));
        $ttl = (int) $request->input('ttl', 3600);

        return $this->ok([
            'token' => UploadToken::make($dir, $ttl, $request->boolean('overwrite', true)),
            'dir' => $dir,
            'expires_at' => now()->addSeconds($ttl)->toIso8601String(),
            'upload_url' => url('/api/files/upload'),
            'chunk_url' => url('/api/files/chunk'),
        ]);
    }

    private function uniqueName(string $name, array &$used): string
    {
        $candidate = $name;
        $info = pathinfo($name);
        $n = 1;

        while (isset($used[mb_strtolower($candidate)])) {
            $candidate = $info['filename'].'-'.$n++.(isset($info['extension']) ? '.'.$info['extension'] : '');
        }

        $used[mb_strtolower($candidate)] = true;

        return $candidate;
    }
}
