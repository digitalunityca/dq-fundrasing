<?php

namespace App\Support;

use App\Models\Page;
use Illuminate\Support\Facades\URL;

/**
 * The public site's URLs in each language. French lives at the root
 * (/campagne/{slug}, /campagne/{slug}/commande), English under /en
 * (/en/campaign/{slug}, /en/campaign/{slug}/checkout). Routes are named
 * storefront.{locale}.{name}; the language comes from the URL.
 */
class Storefront
{
    public const string DEFAULT_LOCALE = 'fr';

    /** A storefront URL in the current language (or the one given). */
    public static function route(string $name, array $parameters = [], ?string $locale = null): string
    {
        return route(self::routeName($name, $locale), $parameters);
    }

    /** The order page link: signed, since it shows the buyer's details. */
    public static function signedRoute(string $name, array $parameters = [], ?string $locale = null): string
    {
        return URL::signedRoute(self::routeName($name, $locale), $parameters);
    }

    public static function routeName(string $name, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return 'storefront.'.(in_array($locale, config('platform.locales'), true) ? $locale : self::DEFAULT_LOCALE).'.'.$name;
    }

    /** The language of a storefront route name ("storefront.en.checkout" → "en"), or null outside the storefront. */
    public static function localeOf(?string $routeName): ?string
    {
        if ($routeName === null || ! preg_match('/^storefront\.([a-z]{2})\./', $routeName, $matches)) {
            return null;
        }

        return in_array($matches[1], config('platform.locales'), true) ? $matches[1] : null;
    }

    /**
     * The page being viewed, in the other language: same campaign, same
     * step, same content page; the order page stays signed.
     */
    public static function alternateUrl(string $locale): string
    {
        $route = request()->route();
        $name = $route?->getName();

        if (self::localeOf($name) === null) {
            return self::route('home', locale: $locale);
        }

        $page = substr((string) $name, strlen('storefront.xx.'));
        $parameters = $route->parameters();

        if ($page === 'page' && ($content = Page::findActiveBySlug((string) ($parameters['pageSlug'] ?? ''))) !== null) {
            $parameters['pageSlug'] = $content->localized('slug', $locale);
        }

        return $page === 'confirmation'
            ? self::signedRoute($page, $parameters, $locale)
            : self::route($page, $parameters, $locale);
    }
}
