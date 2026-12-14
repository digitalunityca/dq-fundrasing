<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\EditProfile;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Taxes\TaxResource;
use App\Filament\Resources\Users\UserResource;
use App\Http\Middleware\SetLocaleFromUser;
use Filament\Actions\Action;
use Filament\Enums\GlobalSearchPosition;
use Filament\Enums\UserMenuPosition;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Resources\Resource;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->domain(config('platform.admin_subdomain').'.'.config('platform.root_domain'))
            ->path('')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->brandName(config('app.name'))
            ->brandLogo(fn (): View => view('filament.admin.brand'))
            ->brandLogoHeight('2.25rem')
            ->login(Login::class)
            ->passwordReset()
            ->profile(EditProfile::class)
            ->colors([
                'primary' => [
                    50 => 'oklch(0.97 0.004 285)',
                    100 => 'oklch(0.94 0.007 285)',
                    200 => 'oklch(0.88 0.012 285)',
                    300 => 'oklch(0.78 0.018 285)',
                    400 => 'oklch(0.62 0.024 285)',
                    500 => 'oklch(0.34 0.026 285)',
                    600 => 'oklch(0.235 0.022 285)',
                    700 => 'oklch(0.2 0.02 285)',
                    800 => 'oklch(0.17 0.018 285)',
                    900 => 'oklch(0.14 0.015 285)',
                    950 => 'oklch(0.1 0.012 285)',
                ],
                'gray' => Color::Slate,
                'info' => Color::hex('#3B8FF3'),
                'success' => Color::hex('#34B1AA'),
                'warning' => Color::hex('#E0B50F'),
            ])
            ->font('Plus Jakarta Sans')
            ->monoFont('JetBrains Mono')
            ->topbar(false)
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16rem')
            ->userMenu(position: UserMenuPosition::Sidebar)
            ->globalSearch(position: GlobalSearchPosition::Sidebar)
            ->maxContentWidth(Width::Full)
            // Labels are closures so they follow each user's language.
            ->navigationGroups([
                NavigationGroup::make(fn (): string => __('Catalogue')),
                NavigationGroup::make(fn (): string => __('Sales')),
                NavigationGroup::make(fn (): string => __('Reports')),
            ])
            // Site pages, users and roles live in the user menu at the foot of the sidebar, next to the profile.
            ->userMenuItems([
                self::userMenuLink('pages', 'Pages', Heroicon::OutlinedDocumentText, PageResource::class),
                self::userMenuLink('taxes', 'Taxes', Heroicon::OutlinedReceiptPercent, TaxResource::class),
                self::userMenuLink('users', 'Users', Heroicon::OutlinedUsers, UserResource::class),
                self::userMenuLink('roles', 'Roles', Heroicon::OutlinedShieldCheck, RoleResource::class),
            ])
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('filament.admin.form-scripts'))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                SetLocaleFromUser::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /**
     * A user-menu link to a resource's list, shown only to users allowed to open it.
     *
     * @param  class-string<\Filament\Resources\Resource>  $resource
     */
    private static function userMenuLink(string $name, string $label, Heroicon $icon, string $resource): Action
    {
        return Action::make($name)
            ->label(fn (): string => __($label))
            ->icon($icon)
            ->url(fn (): string => $resource::getUrl('index'))
            ->visible(fn (): bool => $resource::canViewAny());
    }
}
