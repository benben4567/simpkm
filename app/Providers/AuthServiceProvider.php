<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        // 'App\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // Log Viewer (opcodesio/log-viewer) memakai route & middleware sendiri, BUKAN middleware `admin`.
        // Tanpa gate ini paket mengizinkan semua orang (termasuk tamu) membaca/mengunduh/menghapus log.
        Gate::define('viewLogViewer', function ($user = null) {
            return $user !== null && $user->hasRole('admin') && $user->status === 'aktif';
        });
    }
}
