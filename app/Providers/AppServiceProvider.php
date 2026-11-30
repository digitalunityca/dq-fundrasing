<?php

namespace App\Providers;

use App\Filament\Schemas\Components\TabErrorCount;
use App\Policies\RolePolicy;
use App\Support\AdminDates;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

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
        Gate::policy(Role::class, RolePolicy::class);

        $this->forceHttpsWhenAppUrlIsHttps();

        Tab::configureUsing(fn (Tab $tab): Tab => TabErrorCount::apply($tab));
        AdminDates::configure();
    }

    /**
     * Generate https links (assets, redirects, signed URLs) whenever APP_URL
     * is https, locally behind nginx and on Laravel Cloud alike.
     */
    private function forceHttpsWhenAppUrlIsHttps(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
