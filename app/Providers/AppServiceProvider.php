<?php

namespace App\Providers;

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
        // Unread count and recent items for the dashboard topbar bell popover.
        View::composer('layouts.dashboard', function ($view): void {
            $user = auth()->user();

            $view->with([
                'unreadNotificationCount' => $user ? $user->unreadNotifications()->count() : 0,
                'recentNotifications' => $user
                    ? $user->notifications()->orderByDesc('created_at')->orderByDesc('id')->limit(6)->get()
                    : collect(),
            ]);
        });
    }
}
