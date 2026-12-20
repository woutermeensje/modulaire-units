<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Models\Redirect;
use App\Services\Content\ContentBlocks;
use App\Services\Content\OfferLanding;
use App\Services\Content\ServiceLanding;
use App\Services\Content\ShortcodeRenderer;
use App\Services\Content\UnitTypesOverview;
use App\Support\HeadingOutline;
use App\Support\Locale;
use App\Support\Seo;
use App\Support\SiteUrl;
use App\Support\UnitConfiguration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * Pages (path) whose text is shown as a card per h2 (App\Services\Content\ContentBlocks): the home page and /opties/.
     *
     * @var list<string>
     */
    private const BLOCK_PAGES = ['', 'opties'];

    public function __construct(private ShortcodeRenderer $shortcodes) {}

    public function home(Request $request): View|RedirectResponse
    {
        if ($request->filled('s')) {
            return redirect()->route('search', ['s' => $request->query('s')]);
        }

        return $this->show($request, '');
    }

    /**
     * Resolve any other URL: configured redirects first, then pages by full path, then blog posts by slug.
     */
    public function show(Request $request, string $path = ''): View|RedirectResponse
    {
        $path = trim($path, '/');

        if (Locale::isSource() && $redirect = $this->findRedirect($path)) {
            $redirect->increment('hits');

            return redirect($this->redirectTarget($request, $redirect), $redirect->status_code);
        }

        $page = Page::query()->whereLocalized('path', $path)->first();

        if ($page && ($page->isPublished() || Auth::check())) {
            return $this->renderPage($page, $request);
        }

        if (! str_contains($path, '/') && $path !== '') {
            $post = Post::query()->whereLocalized('slug', $path)->with(['author', 'category'])->first();

            if ($post && ($post->isPublished() || Auth::check())) {
                return app(BlogController::class)->renderPost($post);
            }
        }

        abort(404);
    }

    private function renderPage(Page $page, Request $request): View
    {
        if (OfferLanding::appliesTo($page)) {
            $landing = app(OfferLanding::class)->build($page);

            return view('pages.offer', [
                'page' => $page,
                'landing' => $landing,
                'seo' => Seo::for($page, $page->excerpt ?: $landing['body']),
                'composer' => $this->composer($request),
            ]);
        }

        if (UnitTypesOverview::appliesTo($page)) {
            return view('pages.unit-types', [
                'page' => $page,
                'overview' => app(UnitTypesOverview::class)->build($page),
                'seo' => Seo::for($page, $page->excerpt),
            ]);
        }

        if ($page->source('path') === UsedListingController::PAGE_PATH) {
            return app(UsedListingController::class)->index($page);
        }

        if ($page->template === 'option') {
            $article = app(OfferLanding::class)->article($page);
            // The heading of the text column is the h1 of the page; the content keeps only h2 and lower, aligned left.
            $article['body'] = (string) preg_replace(
                ['/\s+style="\s*text-align:[^"]*"/i', '/<p>(?:\s|&nbsp;|\x{A0})*<\/p>/iu'],
                '',
                HeadingOutline::normalize($article['body'], hasPageHeading: true),
            );

            return view('pages.option', [
                'page' => $page,
                'article' => $article,
                'seo' => Seo::for($page, $page->excerpt ?: $article['body']),
            ]);
        }

        if ($page->template === 'contact') {
            return view('pages.contact', [
                'page' => $page,
                'seo' => Seo::for($page, $page->excerpt),
            ]);
        }

        if ($page->template === 'service') {
            return view('pages.service', [
                'page' => $page,
                'service' => app(ServiceLanding::class)->build($page),
                'seo' => Seo::for($page, $page->excerpt),
            ]);
        }

        // Only the home page uses its hero title as h1 (see partials.hero).
        $heroIsHeading = $page->isHome() && $page->template === 'landing' && ! empty($page->hero['title']);
        $content = HeadingOutline::normalize($this->shortcodes->render($page->content, $page), hasPageHeading: $page->show_title || $heroIsHeading);

        return view('pages.show', [
            'page' => $page,
            'content' => $content,
            // The home page has its h1 in the hero; on other pages the hero title is decoration and the page heading is shown when the content has none.
            'showTitle' => ! $page->isHome() && ($page->show_title || ! HeadingOutline::hasH1($content)),
            'seo' => Seo::for($page, $page->excerpt),
            ...($page->source('path') === '' ? ['composer' => $this->composer($request), 'heroChoices' => $this->heroChoices($page)] : []),
            ...(in_array($page->source('path'), self::BLOCK_PAGES, true) ? ['blocks' => app(ContentBlocks::class)->build($page)] : []),
        ]);
    }

    /**
     * The public unit composer on the home page and the huur- en koopagina's; a shared composition is read from the link, as on /unit-samensteller/.
     *
     * @return array{configuration: array<string, mixed>}
     */
    private function composer(Request $request): array
    {
        return [
            'configuration' => UnitConfiguration::fromShareCode((string) $request->query(UnitConfiguration::SHARE_KEY, '')),
        ];
    }

    /**
     * The two blocks of the home page hero, kopen on the left and huren on the right, each with its own photo; they replace the hero photo and button.
     *
     * @return list<array{image: ?string, title: string, text: string, button_text: string, button_url: string, link_text: string, link_url: string}>
     */
    private function heroChoices(Page $home): array
    {
        $composerUrl = $home->hero['button_url'] ?? '/unit-samensteller/';
        $pageUrl = fn (string $path): string => Page::query()->where('path', $path)->first()?->url() ?? '/'.$path.'/';

        return [
            [
                'image' => '/marketing/units/kantoorunits.jpg',
                'title' => __('Modulaire units kopen'),
                'text' => __('Nieuw of gebruikt, voor een paar units of een heel project. De unit is daarna van jou.'),
                'button_text' => __('Units kopen'),
                'button_url' => $pageUrl('kopen'),
                'link_text' => __('Of stel zelf je unit samen'),
                'link_url' => $composerUrl,
            ],
            [
                'image' => SiteUrl::media($home->hero['image'] ?? null),
                'title' => __('Modulaire units huren'),
                'text' => __('Tijdelijk extra ruimte nodig? Huur een unit voor een paar maanden of een paar jaar.'),
                'button_text' => __('Units huren'),
                'button_url' => $pageUrl('huren'),
                'link_text' => __('Of stel zelf je unit samen'),
                'link_url' => $composerUrl,
            ],
        ];
    }

    /**
     * Absolute target URL: the URL generator would strip the trailing slash, causing a second redirect.
     */
    private function redirectTarget(Request $request, Redirect $redirect): string
    {
        if (str_starts_with($redirect->to_path, 'http://') || str_starts_with($redirect->to_path, 'https://')) {
            return $redirect->to_path;
        }

        return $request->getSchemeAndHttpHost().$request->getBaseUrl().'/'.ltrim($redirect->to_path, '/');
    }

    private function findRedirect(string $path): ?Redirect
    {
        return Redirect::query()->where('from_path', Redirect::normalize($path))->first();
    }
}
