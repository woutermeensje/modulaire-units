<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Services\Content\ShortcodeRenderer;
use App\Services\UnitSearch;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SearchController extends Controller
{
    /**
     * The chosen filter (new or used units), falling back to new units for a missing or unknown value.
     */
    public static function typeFrom(Request $request): string
    {
        $type = (string) $request->query('type', UnitSearch::CONDITION_NEW);

        return array_key_exists($type, UnitSearch::conditions()) ? $type : UnitSearch::CONDITION_NEW;
    }

    /**
     * The search term from the query string, trimmed and at most 100 characters.
     */
    public static function termFrom(Request $request): string
    {
        return Str::limit(trim((string) $request->query('s', '')), 100, '');
    }

    public function __invoke(Request $request, UnitSearch $unitSearch): View
    {
        $query = self::termFrom($request);
        $type = self::typeFrom($request);

        $units = collect();
        $otherResults = collect();

        if ($query !== '') {
            $like = '%'.$query.'%';

            $units = $unitSearch->search($query, $type);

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
            'otherResults' => $otherResults,
            'seo' => $seo,
        ]);
    }
}
