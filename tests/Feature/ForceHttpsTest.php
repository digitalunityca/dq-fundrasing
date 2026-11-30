<?php

use App\Providers\AppServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Boots the provider for a plain-http request, as nginx or a load balancer
 * would hand it over without the https flag.
 */
function bootForHttpRequestWithAppUrl(string $appUrl): void
{
    URL::forceScheme(null);
    URL::setRequest(Request::create('http://dq-fundraising.localhost/'));
    config(['app.url' => $appUrl]);

    (new AppServiceProvider(app()))->boot();
}

it('generates https links when APP_URL is https', function () {
    bootForHttpRequestWithAppUrl('https://dq-fundraising.ca');

    expect(url('/up'))->toBe('https://dq-fundraising.localhost/up');
});

it('keeps the request scheme when APP_URL is http', function () {
    bootForHttpRequestWithAppUrl('http://dq-fundraising.localhost:8090');

    expect(url('/up'))->toBe('http://dq-fundraising.localhost/up');
});
