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
        // Laravel UI ставит Bootstrap 5 — включаем соответствующую пагинацию
        Paginator::useBootstrapFive();
    }
}
