<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Sesi dikeluarkan karena password diganti: arahkan ke login, bukan halaman 401 kosong.
        \Illuminate\Session\Middleware\AuthenticateSession::redirectUsing(fn () => route('login'));
    }
}
