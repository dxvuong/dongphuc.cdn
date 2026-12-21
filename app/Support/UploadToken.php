<?php

namespace App\Support;

use RuntimeException;

/**
 * Token upload ngắn hạn cho trình duyệt.
 *
 * Định dạng: base64url(json payload) + "." + base64url(HMAC-SHA256(phần payload đã base64, CDN_SIGNING_SECRET))
 * Payload: {"p": "images/donhang/123", "e": 1767225600, "o": 1}
 *   p = thư mục được phép upload vào, e = hết hạn (unix time), o = cho phép ghi đè (0/1)
 */
final class UploadToken
{
    public static function make(string $prefix, int $ttl, bool $overwrite = true): string
    {
        $payload = self::b64encode(json_encode([
            'p' => $prefix,
            'e' => time() + $ttl,
            'o' => $overwrite ? 1 : 0,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return $payload.'.'.self::b64encode(hash_hmac('sha256', $payload, self::secret(), true));
    }

    /** @return array{p: string, e: int, o: int}|null */
    public static function verify(string $token): ?array
    {
        $secret = config('cdn.signing_secret');

        if ($secret === '' || substr_count($token, '.') !== 1) {
            return null;
        }

        [$payload, $signature] = explode('.', $token);
        $expected = self::b64encode(hash_hmac('sha256', $payload, $secret, true));

        if (! hash_equals($expected, $signature)) {
            return null;
        }

        $data = json_decode((string) self::b64decode($payload), true);

        if (! is_array($data) || ! isset($data['p'], $data['e']) || (int) $data['e'] < time()) {
            return null;
        }

        return ['p' => (string) $data['p'], 'e' => (int) $data['e'], 'o' => (int) ($data['o'] ?? 1)];
    }

    private static function secret(): string
    {
        $secret = config('cdn.signing_secret');

        if ($secret === '') {
            throw new RuntimeException('Chưa cấu hình CDN_SIGNING_SECRET.');
        }

        return $secret;
    }

    private static function b64encode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function b64decode(string $data): string|false
    {
        return base64_decode(strtr($data, '-_', '+/'), true);
    }
}
