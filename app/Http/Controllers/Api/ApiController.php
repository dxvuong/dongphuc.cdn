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

    /**
     * Record nguồn bên web chính (tùy chọn): table_name = "<database>.<table>", table_id = id record.
     *
     * @return array{table_name: string|null, table_id: int|null}
     */
    protected function source(Request $request, ?int $tableId = null): array
    {
        $request->validate([
            'table_name' => ['nullable', 'string', 'max:191', 'regex:/^[A-Za-z0-9_$.\-]+$/'],
            'table_id' => 'nullable|integer|min:0',
        ]);

        return [
            'table_name' => $request->input('table_name') ?: null,
            'table_id' => $tableId ?? ($request->filled('table_id') ? (int) $request->input('table_id') : null),
        ];
    }

    protected function maxKilobytes(): int
    {
        return config('cdn.max_size_mb') * 1024;
    }
}
