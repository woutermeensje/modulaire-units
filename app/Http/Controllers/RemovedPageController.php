<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\SiteUrl;
use Illuminate\Http\RedirectResponse;

/**
 * URLs that were taken offline in the SEO audit of December 2026 and now lead with a 301 to the page that covers the
 * subject: the shop from the WordPress site (/winkel/, /product/...), the unit overview /units/ (replaced by
 * /modulaire-units/) and the blog archives per author and category. The route names stay, so old links in quotes and
 * content keep working.
 */
class RemovedPageController extends Controller
{
    /**
     * Product (slug) => Dutch path of the page that covers it; other products go to the buy page.
     *
     * @var array<string, string>
     */
    private const PRODUCTS = [
        '10ft-container' => 'kopen/containers',
        '20ft-container' => 'kopen/containers',
        'kantoor-unit-20ft' => 'kopen/kantoorunits',
        'modulaire-unit-10ft' => 'modulaire-units',
        'modulaire-woningunit' => 'modulaire-units',
    ];

    public function shop(): RedirectResponse
    {
        return $this->toPage('kopen');
    }

    public function product(string $slug): RedirectResponse
    {
        return $this->toPage(self::PRODUCTS[$slug] ?? 'kopen');
    }

    public function units(): RedirectResponse
    {
        return $this->toPage('modulaire-units');
    }

    public function blogArchive(): RedirectResponse
    {
        return $this->toPage('blog');
    }

    /**
     * The page in the active language when it is translated, otherwise the Dutch page.
     */
    private function toPage(string $path): RedirectResponse
    {
        $url = Page::query()->where('path', $path)->first()?->url() ?? SiteUrl::path($path);

        return redirect(SiteUrl::absolute($url), 301);
    }
}
