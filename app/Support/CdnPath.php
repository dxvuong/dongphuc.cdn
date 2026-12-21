<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

/**
 * Chuẩn hóa và kiểm tra đường dẫn tương đối gửi lên từ web chính,
 * ví dụ "images/donhang/123/design/abc.jpg".
 */
final class CdnPath
{
    public static function normalize(?string $path): string
    {
        $path = str_replace('\\', '/', trim((string) $path));
        $path = preg_replace('#/+#', '/', $path);

        return trim($path, '/');
    }

    /** Kiểm tra đường dẫn thư mục. */
    public static function dir(?string $dir, string $field = 'dir'): string
    {
        $dir = self::normalize($dir);
        self::assertSafe($dir, $field);

        return $dir;
    }

    /** Kiểm tra đường dẫn file (bao gồm tên file). */
    public static function file(?string $path, string $field = 'path'): string
    {
        $path = self::normalize($path);
        self::assertSafe($path, $field);

        if (substr_count($path, '/') < 1) {
            self::fail($field, 'Đường dẫn file phải nằm trong một thư mục, ví dụ images/abc.jpg.');
        }

        self::assertExtension(basename($path), $field);

        return $path;
    }

    /** Ghép thư mục + tên file rồi kiểm tra. */
    public static function join(string $dir, string $name, string $field = 'name'): string
    {
        $name = trim(str_replace('\\', '/', $name));

        if ($name === '' || str_contains($name, '/')) {
            self::fail($field, 'Tên file không hợp lệ.');
        }

        return self::file(self::normalize($dir).'/'.$name, $field);
    }

    /** Đường dẫn phải nằm trong prefix (dùng cho token upload của trình duyệt). */
    public static function assertWithin(string $path, ?string $prefix, string $field = 'path'): void
    {
        if ($prefix === null || $prefix === '') {
            return;
        }

        if ($path !== $prefix && ! str_starts_with($path, $prefix.'/')) {
            self::fail($field, "Token chỉ cho phép thao tác trong thư mục {$prefix}.");
        }
    }

    public static function depth(string $path): int
    {
        return $path === '' ? 0 : substr_count($path, '/') + 1;
    }

    private static function assertSafe(string $path, string $field): void
    {
        if ($path === '') {
            self::fail($field, 'Đường dẫn không được để trống.');
        }

        if (mb_strlen($path) > 1000) {
            self::fail($field, 'Đường dẫn quá dài.');
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $path)) {
            self::fail($field, 'Đường dẫn chứa ký tự không hợp lệ.');
        }

        $segments = explode('/', $path);

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || str_starts_with($segment, '.')) {
                self::fail($field, 'Đường dẫn không hợp lệ (không được chứa "..", thư mục/file ẩn).');
            }
        }

        if (! in_array($segments[0], config('cdn.allowed_dirs'), true)) {
            self::fail($field, 'Chỉ được lưu trong các thư mục: '.implode(', ', config('cdn.allowed_dirs')).'.');
        }
    }

    private static function assertExtension(string $name, string $field): void
    {
        $parts = explode('.', mb_strtolower($name));
        array_shift($parts); // bỏ phần tên, chỉ giữ các đuôi

        foreach ($parts as $ext) {
            if (in_array($ext, config('cdn.blocked_extensions'), true)) {
                self::fail($field, "Không cho phép đuôi file .{$ext}.");
            }
        }

        $allowed = config('cdn.allowed_extensions');
        $last = end($parts) ?: '';

        if ($allowed !== [] && ! in_array($last, $allowed, true)) {
            self::fail($field, "Không cho phép đuôi file .{$last}.");
        }
    }

    private static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
