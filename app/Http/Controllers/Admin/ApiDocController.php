<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ApiDocs;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class ApiDocController extends Controller
{
    public function __invoke(): View
    {
        $base = rtrim(config('app.url'), '/');

        // Route thực tế đang đăng ký, để đối chiếu với tài liệu
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => str_starts_with($r->uri(), 'api/'))
            ->map(fn ($r) => [
                'methods' => implode('|', array_diff($r->methods(), ['HEAD'])),
                'uri' => '/'.$r->uri(),
                'action' => class_basename($r->getActionName()),
                'middleware' => implode(', ', $r->gatherMiddleware()),
            ])
            ->sortBy('uri')
            ->values();

        return view('admin.api', [
            'groups' => ApiDocs::groups(),
            'base' => $base,
            'routes' => $routes,
            'keyCount' => count(config('cdn.api_keys')),
            'hasSecret' => config('cdn.signing_secret') !== '',
            'cors' => config('cors.allowed_origins'),
            'allowedDirs' => config('cdn.allowed_dirs'),
            'maxSize' => config('cdn.max_size_mb'),
        ]);
    }
}
