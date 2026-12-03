<?php

namespace App\Support;

use App\Http\Controllers\UsedListingController;
use App\Models\Page;
use App\Models\Post;
use App\Models\Unit;
use App\Models\UsedListing;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Model;

/**
 * The path from the home page to a page, such as Home › Huren › Kantoorunits huren. It is shown above the page and
 * added to the <head> as BreadcrumbList schema, so visitors and Google see where a page sits in the site structure.
 */
class Breadcrumbs
{
    /**
     * Records that are not pages hang under a fixed overview page (its Dutch path).
     *
     * @var array<class-string<Model>, string>
     */
    private const PARENT_PAGES = [
        Post::class => 'blog',
        Unit::class => 'modulaire-units',
        Vacancy::class => 'vacatures',
        UsedListing::class => UsedListingController::PAGE_PATH,
    ];

    /**
     * The trail to a record, starting at the home page; empty for the home page and for records without a place in
     * the structure. A parent page that is not published, or not translated in the active language, is skipped.
     *
     * @return list<array{name: string, url: string}>
     */
    public static function for(Model $model): array
    {
        if (! method_exists($model, 'url') || ($model instanceof Page && $model->isHome())) {
            return [];
        }

        $parents = $model instanceof Page ? static::ancestors($model) : static::parentPage($model);

        if ($parents === null) {
            return [];
        }

        return static::trail((string) ($model->title ?? $model->name ?? ''), $model->url(), $parents);
    }

    /**
     * A trail for a page without a record, such as the unit composer: Home › name.
     *
     * @param  list<Page>  $parents
     * @return list<array{name: string, url: string}>
     */
    public static function trail(string $name, string $url, array $parents = []): array
    {
        $crumbs = [['name' => __('Home'), 'url' => SiteUrl::path('')]];

        foreach ($parents as $parent) {
            $crumbs[] = ['name' => (string) $parent->title, 'url' => $parent->url()];
        }

        $crumbs[] = ['name' => $name, 'url' => $url];

        return $crumbs;
    }

    /**
     * BreadcrumbList schema (JSON-LD) for a trail with absolute URLs.
     *
     * @param  list<array{name: string, url: string}>  $crumbs
     * @return array<string, mixed>
     */
    public static function schema(array $crumbs): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $crumb, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['name'],
                'item' => SiteUrl::absolute($crumb['url']),
            ], $crumbs, array_keys($crumbs)),
        ];
    }

    /**
     * Published parent pages from the top down, e.g. "Huren" for /huren/kantoorunits/.
     *
     * @return list<Page>
     */
    private static function ancestors(Page $page): array
    {
        $ancestors = [];
        $parent = $page->parent;

        // The depth limit guards against a page that is (indirectly) its own parent.
        while ($parent !== null && count($ancestors) < 10) {
            if (static::isVisible($parent)) {
                array_unshift($ancestors, $parent);
            }

            $parent = $parent->parent;
        }

        return $ancestors;
    }

    /**
     * The overview page a record hangs under; null when the record type has no place in the structure.
     *
     * @return list<Page>|null
     */
    private static function parentPage(Model $model): ?array
    {
        $path = self::PARENT_PAGES[$model::class] ?? null;

        if ($path === null) {
            return null;
        }

        $page = Page::query()->where('path', $path)->first();

        return $page !== null && static::isVisible($page) ? [$page] : [];
    }

    private static function isVisible(Page $page): bool
    {
        return ! $page->isHome() && $page->isPublished() && $page->hasTranslation();
    }
}
