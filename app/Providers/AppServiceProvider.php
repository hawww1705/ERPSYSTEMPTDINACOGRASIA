<?php

namespace App\Providers;

use App\Models\CompanySetting;
use App\Models\ErpNotification;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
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
}
