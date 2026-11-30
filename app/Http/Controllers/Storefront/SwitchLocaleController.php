<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetStorefrontLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SwitchLocaleController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        $request->session()->put(SetStorefrontLocale::SESSION_KEY, $locale);

        return redirect()->back(fallback: route('storefront.home'));
    }
}
