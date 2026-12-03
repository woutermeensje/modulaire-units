<?php

namespace App\Services\Content;

use App\Models\Page;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Collection;

/**
 * Links the huur- en koopsubpagina's to the example units with a price (/units/...), in both directions: a landing page
 * shows the units that fit it, and a unit links to the landing pages it fits. The choice follows the text of each
 * unit, e.g. the basis unit is described as canteen, construction and office unit. A unit that does not exist or is
 * offline is skipped.
 */
class ExampleUnits
{
    /**
     * Slug of a subpage of /huren/ and /kopen/ => slugs of the example units, most fitting first.
     *
     * @var array<string, list<string>>
     */
    public const PAGES = [
        'kantoorunits' => ['basis-unit', 'geschakelde-units'],
        'kantines' => ['basis-unit', 'geschakelde-units'],
        'kantine' => ['basis-unit', 'geschakelde-units'],
        'bouwunits' => ['basis-unit', 'gestapelde-units'],
        'portiersloge' => ['portiersloge-3x3'],
        'schakelunits' => ['geschakelde-units', 'gestapelde-units'],
        'flex-units' => ['geschakelde-units', 'gestapelde-units'],
        'noodgebouw' => ['geschakelde-units', 'basis-unit'],
        'klaslokalen' => ['geschakelde-units', 'basis-unit'],
        'modulaire-kleedkamers' => ['basis-unit'],
    ];

    /**
     * The published example units for a huur- or koopsubpagina.
     *
     * @return Collection<int, Unit>
     */
    public function forPage(Page $page): Collection
    {
        $slugs = OfferLanding::section($page) === OfferLanding::SALE_SECTION ? [] : (self::PAGES[$page->source('slug')] ?? []);

        if ($slugs === [] || $page->source('path') === OfferLanding::section($page)) {
            return new Collection;
        }

        return Unit::query()->published()->translated()->whereIn('slug', $slugs)->get()
            ->sortBy(fn (Unit $unit): int => (int) array_search($unit->source('slug'), $slugs, true))
            ->values();
    }

    /**
     * The published huur- and koopsubpagina's an example unit fits, rental pages first.
     *
     * @return Collection<int, Page>
     */
    public function pagesFor(Unit $unit): Collection
    {
        $slugs = array_keys(array_filter(self::PAGES, fn (array $units): bool => in_array($unit->source('slug'), $units, true)));

        if ($slugs === []) {
            return new Collection;
        }

        $paths = [];

        foreach (['huren', 'kopen'] as $section) {
            foreach ($slugs as $slug) {
                $paths[] = $section.'/'.$slug;
            }
        }

        return Page::query()->published()->whereIn('path', $paths)->get()
            ->filter(fn (Page $page): bool => $page->hasTranslation())
            ->sortBy(fn (Page $page): int => array_search($page->source('path'), $paths, true))
            ->values();
    }
}
