<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $helperFile = app_path('Helpers/helpers.php');
        if (file_exists($helperFile)) {
            require_once $helperFile;
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);

        if (config('app.env') === 'production' || request()->isSecure() || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Dynamically sync session.secure with actual request HTTPS state (supports local HTTP & hosting HTTPS/proxy)
        if (!app()->runningInConsole() && env('SESSION_SECURE_COOKIE') === null) {
            config(['session.secure' => request()->isSecure()]);
        }

        // Portable Auto-Symlink check (self-heals when moving between localhost & cPanel/hosting)
        $this->ensureStorageSymlink();

        // Register automatic Google Indexing API observers for Articles and Listings
        \App\Models\Article::observe(\App\Observers\ArticleObserver::class);
        \App\Models\Listing::observe(\App\Observers\ListingObserver::class);

        Gate::before(function ($user, $ability) {
            if (method_exists($user, 'hasRole') && $user->hasRole('admin')) {
                return true;
            }
            return null;
        });

        // Basic settings shared to all views
        View::composer('*', function ($view) {
            // Retrieve actual settings from DB, falling back to empty array if not migrated
            try {
                $dbSettings = \App\Models\Setting::pluck('value', 'key')->toArray();
                $popupWidget = \App\Models\PopupWidget::first();
                
                if (!empty($dbSettings['brand_name'])) {
                    config(['mail.from.name' => $dbSettings['brand_name']]);
                }
                if (!empty($dbSettings['seo_site_title'])) {
                    config(['app.name' => $dbSettings['seo_site_title']]);
                }
            } catch (\Exception $e) {
                $dbSettings = [];
                $popupWidget = null;
            }
            $view->with('siteSettings', $dbSettings);
            $view->with('popupWidget', $popupWidget);
        });

        // Set Google Auth config dynamically
        try {
            $dbSettings = \App\Models\Setting::pluck('value', 'key')->toArray();
            if (!empty($dbSettings['google_login_active']) && $dbSettings['google_login_active'] == '1') {
                config([
                    'services.google.client_id' => $dbSettings['google_client_id'] ?? '',
                    'services.google.client_secret' => $dbSettings['google_client_secret'] ?? '',
                    'services.google.redirect' => url('/auth/google/callback'),
                ]);
            }
        } catch (\Exception $e) {
            // DB not ready yet
        }
    }

    /**
     * Automatically verify and heal public/storage -> storage/app/public symlink
     * so images remain portable across localhost and shared hosting/cPanel.
     */
    protected function ensureStorageSymlink(): void
    {
        if (app()->runningInConsole()) {
            return;
        }

        try {
            $target = storage_path('app/public');
            $link = public_path('storage');

            if (!is_dir($target)) {
                @mkdir($target, 0755, true);
            }

            $realTarget = @realpath($target);
            $realLink = @realpath($link);

            // Already valid symlink / junction pointing to storage/app/public
            if ($realTarget && $realLink && $realLink === $realTarget) {
                return;
            }

            // If a real non-symlink directory exists, do not delete it automatically
            if (file_exists($link) && !is_link($link)) {
                return;
            }

            // Remove broken symlink
            if (is_link($link)) {
                @unlink($link);
            }

            // Attempt native symlink() first (guarded against disabled functions on shared hosting)
            if (function_exists('symlink')) {
                @symlink($target, $link);
            }

            // Fallback via Laravel storage:link command if still missing
            if (!file_exists($link)) {
                \Illuminate\Support\Facades\Artisan::call('storage:link');
            }
        } catch (\Throwable $e) {
            // Silently fall back to dynamic Route::get('storage/{path}') when symlink() is disabled
        }
    }
}
