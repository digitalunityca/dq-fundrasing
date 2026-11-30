<?php

namespace App\Providers;

use App\Filament\Schemas\Components\TabErrorCount;
use App\Http\Middleware\ResolveStorefrontCampaign;
use App\Http\Middleware\SetStorefrontLocale;
use App\Policies\RolePolicy;
use App\Support\AdminDates;
use App\Support\PasswordPolicy;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;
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

        Password::defaults(fn (): Password => PasswordPolicy::rule());

        $this->forceHttpsWhenAppUrlIsHttps();

        Tab::configureUsing(fn (Tab $tab): Tab => TabErrorCount::apply($tab));
        AdminDates::configure();

        // Storefront components re-resolve their campaign and language on every Livewire update.
        Livewire::addPersistentMiddleware([ResolveStorefrontCampaign::class, SetStorefrontLocale::class]);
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
