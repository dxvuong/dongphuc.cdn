<?php

namespace App\Http\Controllers\Api;

use App\Support\CdnPath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

class UploadController extends ApiController
{
    /**
     * POST /api/files/upload
     * - file: file upload (multipart)  HOẶC  content_base64: nội dung base64 (có thể kèm "data:image/png;base64,")
     * - path: "images/donhang/123/design/abc.jpg"  HOẶC  dir + name (không gửi name thì dùng tên file gốc)
     * - overwrite: 1/0 (mặc định 1)
     * - table_name, table_id (tùy chọn): record nguồn bên web chính, vd manhnguyen_tramdongphuc.don_hang_file_di_so_do + 231
     */
    public function upload(Request $request): JsonResponse
    {
        $source = $this->source($request);

        if ($request->hasFile('file')) {
            $request->validate(['file' => 'file|max:'.$this->maxKilobytes()]);
            $file = $request->file('file');
            $path = $this->targetPath($request, $file->getClientOriginalName());

            return $this->ok(['file' => $this->store->storeUploaded($file, $path, $this->overwrite($request), $this->client($request), $source)], 201);
        }

        $request->validate(['content_base64' => 'required|string']);
        $content = $this->decodeBase64($request->input('content_base64'));
        $path = $this->targetPath($request);

        return $this->ok(['file' => $this->store->storeContent($content, $path, $this->overwrite($request), $this->client($request), $source)], 201);
    }

    /**
     * POST /api/files/upload-many
     * - dir: thư mục đích, files[]: nhiều file, names[] (tùy chọn): tên tương ứng từng file
     * - table_name, table_ids[] (tùy chọn): record nguồn tương ứng từng file
     */
    public function uploadMany(Request $request): JsonResponse
    {
        $request->validate([
            'dir' => 'required|string',
            'files' => 'required|array|min:1',
            'files.*' => 'file|max:'.$this->maxKilobytes(),
            'names' => 'nullable|array',
            'names.*' => 'nullable|string',
            'table_ids' => 'nullable|array',
            'table_ids.*' => 'nullable|integer|min:0',
        ]);
        $this->source($request);
        $tableIds = $request->input('table_ids', []);

        $dir = CdnPath::dir($request->input('dir'));
        $this->assertPrefix($request, $dir, 'dir');
        $names = $request->input('names', []);

        // Kiểm tra hết tên file trước rồi mới lưu, tránh lưu dở dang
        $targets = [];
        foreach ($request->file('files') as $i => $file) {
            $targets[$i] = CdnPath::join($dir, (string) (($names[$i] ?? null) ?: $file->getClientOriginalName()), "names.$i");
        }

        $saved = [];
        foreach ($request->file('files') as $i => $file) {
            $tableId = isset($tableIds[$i]) && $tableIds[$i] !== '' ? (int) $tableIds[$i] : null;
            $saved[] = $this->store->storeUploaded($file, $targets[$i], $this->overwrite($request), $this->client($request), $this->source($request, $tableId));
        }

        return $this->ok(['files' => $saved], 201);
    }

    /**
     * POST /api/files/chunk  — upload file nặng theo từng phần, gửi lần lượt từng phần.
     * - upload_id (hoặc dzuuid): mã duy nhất cho 1 file, do client tạo (vd uuid)
     * - index (hoặc dzchunkindex): thứ tự phần, bắt đầu từ 0
     * - total (hoặc dztotalchunkcount): tổng số phần
     * - file: nội dung phần đó
     * - path  HOẶC  dir + name: đường dẫn file đích (không gửi name thì dùng tên file gốc của phần upload)
     * - table_name, table_id (tùy chọn): record nguồn bên web chính, gửi kèm ở phần cuối (hoặc mọi phần)
     * Hỗ trợ sẵn tham số chunk của Dropzone.js.
     */
    public function chunk(Request $request): JsonResponse
    {
        $request->merge([
            'upload_id' => $request->input('upload_id', $request->input('dzuuid')),
            'index' => $request->input('index', $request->input('dzchunkindex')),
            'total' => $request->input('total', $request->input('dztotalchunkcount')),
        ]);

        $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[A-Za-z0-9\-_]{8,64}$/'],
            'total' => 'required|integer|min:1|max:'.config('cdn.chunk_max_parts'),
            'index' => 'required|integer|min:0|lt:total',
            'file' => 'required|file|max:'.$this->maxKilobytes(),
        ]);

        $path = $this->targetPath($request, $request->file('file')->getClientOriginalName());
        $source = $this->source($request);
        $overwrite = $this->overwrite($request);

        if (! $overwrite && $this->store->exists($path)) {
            throw ValidationException::withMessages(['path' => "File {$path} đã tồn tại."]);
        }

        $total = (int) $request->input('total');
        $uploadKey = hash('sha256', $this->client($request).'|'.$request->input('upload_id'));
        $chunkDir = config('cdn.chunk_dir').'/'.$uploadKey;
        $this->store->ensureDirectory($chunkDir);

        // Gắn upload_id với 1 đường dẫn đích duy nhất
        $metaFile = $chunkDir.'/meta.json';
        if (is_file($metaFile)) {
            $meta = json_decode((string) file_get_contents($metaFile), true) ?: [];
            if (($meta['path'] ?? null) !== $path || (int) ($meta['total'] ?? 0) !== $total) {
                throw ValidationException::withMessages(['upload_id' => 'upload_id này đang dùng cho file/tổng số phần khác.']);
            }
        } else {
            file_put_contents($metaFile, json_encode([
                'path' => $path,
                'total' => $total,
                'original_name' => $request->input('original_name', basename($path)),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        }

        $request->file('file')->move($chunkDir, sprintf('%05d.part', (int) $request->input('index')));

        $received = count(glob($chunkDir.'/*.part') ?: []);

        if ($received < $total) {
            return $this->ok(['completed' => false, 'received' => $received, 'total' => $total]);
        }

        $lock = Cache::lock('cdn-chunk-'.$uploadKey, 600);

        if (! $lock->get()) {
            return $this->ok(['completed' => false, 'assembling' => true, 'received' => $received, 'total' => $total], 202);
        }

        try {
            if (! is_dir($chunkDir)) { // request khác đã ghép xong
                return $this->ok(['completed' => true, 'file' => $this->store->info($path)]);
            }

            $meta = json_decode((string) file_get_contents($metaFile), true) ?: [];
            $assembled = $this->assemble($chunkDir, $total);
            $info = $this->store->storeFromLocal($assembled, $path, $overwrite, $meta['original_name'] ?? null, $this->client($request), $source);

            return $this->ok(['completed' => true, 'file' => $info], 201);
        } finally {
            File::deleteDirectory($chunkDir);
            $lock->release();
        }
    }

    private function assemble(string $chunkDir, int $total): string
    {
        $target = $chunkDir.'/assembled.tmp';
        $out = fopen($target, 'wb');
        $maxBytes = config('cdn.max_size_mb') * 1024 * 1024;
        $size = 0;

        try {
            for ($i = 0; $i < $total; $i++) {
                $part = sprintf('%s/%05d.part', $chunkDir, $i);

                if (! is_file($part)) {
                    throw ValidationException::withMessages(['index' => "Thiếu phần số {$i}."]);
                }

                $size += filesize($part);
                if ($size > $maxBytes) {
                    throw ValidationException::withMessages(['file' => 'File vượt quá '.config('cdn.max_size_mb').'MB.']);
                }

                $in = fopen($part, 'rb');
                stream_copy_to_stream($in, $out);
                fclose($in);
            }
        } finally {
            fclose($out);
        }

        return $target;
    }

    private function decodeBase64(string $data): string
    {
        if (preg_match('/^data:[^;]+;base64,/', $data, $m)) {
            $data = substr($data, strlen($m[0]));
        }

        $content = base64_decode(str_replace(' ', '+', $data), true);

        if ($content === false || $content === '') {
            throw ValidationException::withMessages(['content_base64' => 'Dữ liệu base64 không hợp lệ.']);
        }

        if (strlen($content) > config('cdn.max_size_mb') * 1024 * 1024) {
            throw ValidationException::withMessages(['content_base64' => 'File vượt quá '.config('cdn.max_size_mb').'MB.']);
        }

        return $content;
    }
}
