<?php

namespace App\Http\Middleware;

use App\Support\UploadToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Xác thực API.
 *  - API key (header "X-Api-Key" hoặc "Authorization: Bearer <key>"): toàn quyền, dùng cho web chính gọi server-to-server.
 *  - Token upload đã ký (Authorization: Bearer <token>): chỉ dùng cho route có ability "upload",
 *    và chỉ được ghi trong thư mục ghi trong token (dùng cho trình duyệt upload thẳng).
 *
 * Route dùng: ->middleware('cdn.auth') hoặc ->middleware('cdn.auth:upload')
 */
class AuthenticateCdn
{
    public function handle(Request $request, Closure $next, string $ability = 'full'): Response
    {
        $credential = (string) ($request->header('X-Api-Key') ?: $request->bearerToken());

        if ($credential !== '' && $this->isApiKey($credential)) {
            $request->attributes->set('cdn_client', 'api-key:'.substr(hash('sha256', $credential), 0, 8));
            $request->attributes->set('cdn_prefix', null);
            $request->attributes->set('cdn_overwrite_allowed', true);

            return $next($request);
        }

        if ($ability === 'upload' && $credential !== '' && ($token = UploadToken::verify($credential))) {
            $request->attributes->set('cdn_client', 'token:'.$request->ip());
            $request->attributes->set('cdn_prefix', trim($token['p'], '/'));
            $request->attributes->set('cdn_overwrite_allowed', (bool) $token['o']);

            return $next($request);
        }

        return response()->json(['success' => false, 'message' => 'Không có quyền truy cập (sai API key hoặc token hết hạn).'], 401);
    }

    private function isApiKey(string $credential): bool
    {
        foreach (config('cdn.api_keys') as $key) {
            if ($key !== '' && hash_equals($key, $credential)) {
                return true;
            }
        }

        return false;
    }
}
