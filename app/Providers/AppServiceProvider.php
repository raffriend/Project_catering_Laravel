<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        View::composer('partials.notification-bell', function ($view) {
            $user = Auth::user();
            if ($user && Schema::hasTable('notifications')) {
                $view->with('bellUnreadCount', $user->unreadNotifications()->count());
                $view->with('bellNotifications', $user->notifications()->latest()->limit(8)->get());
            } else {
                $view->with('bellUnreadCount', 0);
                $view->with('bellNotifications', collect());
            }
        });
    }
}
