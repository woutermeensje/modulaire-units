<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\UnitTerm;
use App\Support\SiteUrl;
use Illuminate\Http\RedirectResponse;

/**
 * URLs that were taken offline in the SEO audit of December 2026 and now lead with a 301 to the page that covers the
 * subject: the shop from the WordPress site (/winkel/, /product/...), the unit overview /units/ (replaced by
 * /modulaire-units/), the blog archives per author and category and the unit category archives. The route names stay,
 * so old links in quotes and content keep working.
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

    /**
     * Unit category (taxonomy => Dutch slug) => Dutch path of the page that covers it; others go to the unit overview.
     *
     * @var array<string, array<string, string>>
     */
    private const UNIT_TERMS = [
        UnitTerm::TYPE => [
            'bouw-unit' => 'huren/bouwunits',
            'container' => 'huren/containers',
            'festivals' => 'huren/festivals-units',
            'kantine-unit' => 'huren/kantines',
            'kantoorunit' => 'huren/kantoorunits',
            'kleedkamer-unit' => 'huren/modulaire-kleedkamers',
            'noodgebouwen' => 'huren/noodgebouw',
            'portacabin' => 'huren/kantoorunits',
            'portiersloge' => 'huren/portiersloge',
            'portierslodge' => 'huren/portiersloge',
            'sanitaire-unit' => 'huren/sanitaire-units',
            'schakelbare-vierkante-unit' => 'huren/schakelunits',
            'schoolunit' => 'huren/klaslokalen',
            'woon-unit' => 'huren/slaapunits',
        ],
        UnitTerm::CONDITION => [
            'gebruikt' => 'gebruikt',
        ],
        UnitTerm::OFFER => [
            'huur' => 'huren',
            'koop' => 'kopen',
        ],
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
     * The unit category archives from the WordPress site (/unit-type/..., /conditie/..., /aanbod/...) were empty and
     * only used crawl budget. A type goes to its rent page, because rent is the focus; a category without its own page
     * goes to the unit overview.
     */
    public function unitTerm(string $prefix, string $slug): RedirectResponse
    {
        $taxonomy = UnitTerm::taxonomyForPrefix($prefix);
        $dutchSlug = UnitTerm::query()->where('taxonomy', $taxonomy)->whereLocalized('slug', $slug)->value('slug') ?? $slug;

        return $this->toPage(self::UNIT_TERMS[$taxonomy][$dutchSlug] ?? 'modulaire-units');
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
