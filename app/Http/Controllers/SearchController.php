<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Models\Unit;
use App\Models\UsedListing;
use App\Services\Content\ShortcodeRenderer;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SearchController extends Controller
{
    public const TYPE_NEW = 'new';

    public const TYPE_USED = 'used';

    /**
     * The filter in the search bar of the top bar: new units from the catalogue or used units offered on /gebruikt/.
     *
     * @return array<string, string>
     */
    public static function types(): array
    {
        return [
            self::TYPE_NEW => __('Nieuw'),
            self::TYPE_USED => __('Gebruikt'),
        ];
    }

    /**
     * The chosen filter, falling back to new units for a missing or unknown value.
     */
    public static function typeFrom(Request $request): string
    {
        $type = (string) $request->query('type', self::TYPE_NEW);

        return array_key_exists($type, self::types()) ? $type : self::TYPE_NEW;
    }

    public function __invoke(Request $request): View
    {
        $query = Str::limit(trim((string) $request->query('s', '')), 100, '');
        $type = self::typeFrom($request);

        $units = collect();
        $usedListings = collect();
        $otherResults = collect();

        if ($query !== '') {
            $like = '%'.$query.'%';

            if ($type === self::TYPE_USED) {
                $usedListings = UsedListing::query()->published()
                    ->where(fn ($builder) => $builder
                        ->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('brand', 'like', $like)
                        ->orWhere('location', 'like', $like))
                    ->latest('published_at')
                    ->get();
            } else {
                $units = Unit::query()->published()->translated()->with('terms')
                    ->whereLocalizedLike(['title', 'content'], $like)
                    ->orderBy('sort')
                    ->get();
            }

            $pages = Page::query()->published()->translated()
                ->whereLocalizedLike(['title', 'content'], $like)
                ->limit(20)
                ->get()
                ->map(fn (Page $page): array => [
                    'url' => $page->url(),
                    'title' => $page->title,
                    'excerpt' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags(ShortcodeRenderer::strip($page->content)))), 160),
                ]);

            $posts = Post::query()->published()->translated()
                ->whereLocalizedLike(['title', 'content'], $like)
                ->limit(20)
                ->get()
                ->map(fn (Post $post): array => [
                    'url' => $post->url(),
                    'title' => $post->title,
                    'excerpt' => $post->summary(25),
                ]);

            $otherResults = $pages->concat($posts);
        }

        $seo = Seo::make($query !== '' ? __('Zoekresultaten voor “:query”', ['query' => $query]) : __('Zoeken'));
        $seo->noindex = true;

        return view('search.index', [
            'query' => $query,
            'type' => $type,
            'units' => $units,
            'usedListings' => $usedListings,
            'otherResults' => $otherResults,
            'seo' => $seo,
        ]);
    }
}
