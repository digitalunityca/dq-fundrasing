<?php

use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\PageController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Middleware\ResolveStorefrontCampaign;
use App\Http\Middleware\SetStorefrontLocale;
use App\Livewire\Storefront\CampaignPage;
use App\Livewire\Storefront\CheckoutPage;
use App\Livewire\Storefront\ConfirmationPage;
use App\Livewire\Storefront\OrganizeCampaignPage;
use Illuminate\Support\Facades\Route;

/*
| The public site lives on the root domain, French at the root and English
| under /en, with each language's own words in the paths. The admin keeps
| its own subdomain (Filament).
*/
// English first: French content pages (/{pageSlug}) would otherwise catch /en.
$paths = [
    'en' => ['prefix' => 'en', 'campaign' => 'campaign', 'checkout' => 'checkout', 'organize' => 'organize-a-campaign'],
    'fr' => ['prefix' => '', 'campaign' => 'campagne', 'checkout' => 'commande', 'organize' => 'organiser-une-campagne'],
];

Route::domain(config('platform.root_domain'))->group(function () use ($paths): void {
    // One endpoint per store, registered in that store's Stripe dashboard.
    Route::post('webhooks/stripe/{store}', StripeWebhookController::class)->name('webhooks.stripe');

    foreach ($paths as $locale => $words) {
        Route::prefix($words['prefix'])
            ->middleware(SetStorefrontLocale::class)
            ->name("storefront.{$locale}.")
            ->group(function () use ($words): void {
                Route::get('/', HomeController::class)->name('home');
                Route::get($words['organize'], OrganizeCampaignPage::class)->name('organize');

                Route::prefix("{$words['campaign']}/{campaignSlug}")
                    ->where(['campaignSlug' => '[a-z0-9-]+'])
                    ->middleware(ResolveStorefrontCampaign::class)
                    ->group(function () use ($words): void {
                        Route::get('/', CampaignPage::class)->name('campaign');
                        Route::get($words['checkout'], CheckoutPage::class)->name('checkout');
                        Route::get("{$words['checkout']}/{order}", ConfirmationPage::class)->name('confirmation');
                    });

                // Content pages last, so they never shadow the routes above.
                Route::get('{pageSlug}', PageController::class)->where('pageSlug', '[a-z0-9-]+')->name('page');
            });
    }
});
