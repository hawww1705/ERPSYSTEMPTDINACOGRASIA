<?php

namespace App\Providers;

use App\Models\CompanySetting;
use App\Models\ErpNotification;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DemoSeeder;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        Paginator::defaultView('vendor.pagination.glass');

        if (! $this->app->runningInConsole()) {
            if (request()->header('x-forwarded-proto') === 'https' || str_starts_with((string) config('app.url'), 'https://')) {
                URL::forceScheme('https');
            }

            $this->ensureDemoDatabaseReady();
        }

        View::composer('layouts.app', function ($view) {
            if (Schema::hasTable('erp_notifications')) {
                $notifications = ErpNotification::orderBy('is_read')
                    ->orderByRaw("CASE severity WHEN 'danger' THEN 1 WHEN 'warning' THEN 2 ELSE 3 END")
                    ->latest()
                    ->limit(10)
                    ->get();
                $unreadCount = ErpNotification::where('is_read', false)->count();
            } else {
                $notifications = collect();
                $unreadCount = 0;
            }

            $company = Schema::hasTable('company_settings') ? CompanySetting::first() : null;

            $view->with([
                'topbarNotifications' => $notifications,
                'topbarUnreadCount' => $unreadCount,
                'appCompany' => $company,
            ]);
        });
    }

    /**
     * Memastikan database demo SQLite otomatis terbentuk, termigrasi, dan terisi DemoSeeder
     * pada deploy cloud (mis. Railway) saat container pertama kali berjalan.
     */
    protected function ensureDemoDatabaseReady(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        try {
            if (config('database.default') === 'sqlite') {
                $dbPath = (string) config('database.connections.sqlite.database');
                if ($dbPath !== ':memory:' && $dbPath !== '' && ! file_exists($dbPath)) {
                    @mkdir(dirname($dbPath), 0775, true);
                    @touch($dbPath);
                }
            }

            if (! Schema::hasTable('users')) {
                Artisan::call('migrate', ['--force' => true]);
            }

            if (Schema::hasTable('users') && User::count() === 0) {
                Artisan::call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
