<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Giao diện admin dùng CSS tự viết, markup phân trang theo kiểu Bootstrap 5
        Paginator::useBootstrapFive();
    }
}
