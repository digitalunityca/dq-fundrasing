<?php

namespace App\Providers;

use App\Filament\Schemas\Components\TabErrorCount;
use App\Policies\RolePolicy;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Support\Facades\Gate;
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

        Tab::configureUsing(fn (Tab $tab): Tab => TabErrorCount::apply($tab));
    }
}
