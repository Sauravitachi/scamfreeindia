<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('customer.auth', function ($app) {
            return new \App\Services\Customer\AuthService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        date_default_timezone_set('Asia/Kolkata');
        \App\Models\ScamRegistration::observe(\App\Observers\ScamRegistrationObserver::class);
        \App\Models\ScamLead::observe(\App\Observers\ScamLeadObserver::class);
        \App\Models\LawyerLead::observe(\App\Observers\ScamLeadObserver::class);
        \App\Models\VltradingLead::observe(\App\Observers\ScamLeadObserver::class);

        \Spatie\Activitylog\Models\Activity::saving(function (\Spatie\Activitylog\Models\Activity $activity) {
            if (! $activity->getExtraProperty('ip_address') && app()->bound('request')) {
                $activity->properties = $activity->properties->put('ip_address', request()->ip());
            }
        });
    }
}
