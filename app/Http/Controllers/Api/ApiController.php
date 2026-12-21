<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FileStore;
use App\Support\CdnPath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class ApiController extends Controller
{
    public function __construct(protected FileStore $store) {}

    protected function ok(array $data = [], int $status = 200): JsonResponse
    {
        return response()->json(['success' => true] + $data, $status, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Đọc đường dẫn file đích: "path" hoặc "dir" + "name" (hoặc tên file gốc nếu không gửi name). */
    protected function targetPath(Request $request, ?string $fallbackName = null): string
    {
        if ($request->filled('path')) {
            $path = CdnPath::file($request->input('path'));
        } else {
            $request->validate(['dir' => 'required|string']);
            $name = (string) ($request->input('name') ?: $fallbackName);
            $path = CdnPath::join(CdnPath::dir($request->input('dir')), $name);
        }

        $this->assertPrefix($request, $path);

        return $path;
    }

    protected function assertPrefix(Request $request, string $path, string $field = 'path'): void
    {
        CdnPath::assertWithin($path, $request->attributes->get('cdn_prefix'), $field);
    }

    /** Mặc định ghi đè (giống $file->move() ở web chính); token có thể cấm ghi đè. */
    protected function overwrite(Request $request): bool
    {
        return $request->boolean('overwrite', true) && $request->attributes->get('cdn_overwrite_allowed', true);
    }

    protected function client(Request $request): ?string
    {
        return $request->attributes->get('cdn_client');
    }

    protected function maxKilobytes(): int
    {
        return config('cdn.max_size_mb') * 1024;
    }
}
