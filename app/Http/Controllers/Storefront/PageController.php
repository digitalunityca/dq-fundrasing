<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Contracts\View\View;

/** A content page (policy, FAQ…) of the public site, in the visitor's language. */
class PageController extends Controller
{
    public function __invoke(string $pageSlug): View
    {
        $page = Page::findActiveBySlug($pageSlug);

        abort_if($page === null, 404);

        return view('storefront.page', ['page' => $page]);
    }
}
