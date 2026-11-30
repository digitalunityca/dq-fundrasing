<?php

use App\Http\Controllers\Storefront\PageController;
use App\Http\Controllers\Storefront\ReferralController;
use App\Http\Controllers\Storefront\SwitchLocaleController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Middleware\ResolveStorefrontCampaign;
use App\Http\Middleware\SetStorefrontLocale;
use App\Livewire\Storefront\CampaignPage;
use App\Livewire\Storefront\CheckoutPage;
use App\Livewire\Storefront\ConfirmationPage;
use Illuminate\Support\Facades\Route;

$rootDomain = config('platform.root_domain');

Route::domain($rootDomain)->group(function (): void {
    Route::get('/', fn () => view('welcome'));

    // One endpoint per store, registered in that store's Stripe dashboard.
    Route::post('webhooks/stripe/{store}', StripeWebhookController::class)->name('webhooks.stripe');
});

// Campaign storefronts: {slug}.{root_domain}. The admin subdomain is left to Filament.
Route::domain('{campaignSlug}.'.$rootDomain)
    ->where(['campaignSlug' => '(?!'.preg_quote(config('platform.admin_subdomain')).'\.)[a-z0-9-]+'])
    ->middleware([ResolveStorefrontCampaign::class, SetStorefrontLocale::class])
    ->name('storefront.')
    ->group(function (): void {
        Route::get('/', CampaignPage::class)->name('home');
        Route::get('r/{code}', ReferralController::class)->name('referral');
        Route::get('langue/{locale}', SwitchLocaleController::class)->whereIn('locale', config('platform.locales'))->name('locale');
        Route::get('commande', CheckoutPage::class)->name('checkout');
        Route::get('commande/{order}', ConfirmationPage::class)->name('confirmation');
        // Content pages last, so they never shadow the routes above.
        Route::get('{pageSlug}', PageController::class)->where('pageSlug', '[a-z0-9-]+')->name('page');
    });
