<?php

namespace App\Http\Controllers;

use App\Models\Redirect;
use App\Models\Unit;
use App\Models\UnitTerm;
use App\Services\Content\ExampleUnits;
use App\Services\Content\ShortcodeRenderer;
use App\Support\Locale;
use App\Support\Seo;
use App\Support\SiteUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function taxonomy(Request $request, string $prefix, string $slug): View|RedirectResponse
    {
        $term = UnitTerm::query()
            ->where('taxonomy', UnitTerm::taxonomyForPrefix($prefix))
            ->whereLocalized('slug', $slug)
            ->first();

        if ($term === null) {
            return $this->redirectOrFail($request);
        }

        return view('units.index', [
            'units' => $term->units()->published()->translated()->with('terms')->orderBy('sort')->latest('published_at')->get(),
            'archiveTitle' => $term->name,
            'seo' => Seo::make(
                $term->name.' - '.__('Modulaire units'),
                $term->description ?: __('Bekijk alle modulaire units in de categorie :name van ModulaireHuisvesting.nl en vraag vrijblijvend informatie of een offerte aan.', ['name' => $term->name]),
                $term->url(),
            )->withAlternates(fn (): string => $term->url(), $term),
        ]);
    }

    public function show(Request $request, string $slug): View|RedirectResponse
    {
        $unit = Unit::query()->whereLocalized('slug', $slug)->with('terms')->first();

        if ($unit === null) {
            return $this->redirectOrFail($request);
        }

        abort_unless($unit->isPublished() || Auth::check(), 404);

        $relatedUnits = Unit::query()->published()->translated()->with('terms')
            ->whereKeyNot($unit->id)
            ->orderBy('sort')->latest('published_at')
            ->limit(4)
            ->get();

        return view('units.show', [
            'unit' => $unit,
            'content' => app(ShortcodeRenderer::class)->render($unit->content),
            'relatedUnits' => $relatedUnits,
            'landingPages' => app(ExampleUnits::class)->pagesFor($unit),
            'viewer' => $unit->viewer(),
            'seo' => Seo::for($unit, $unit->summary(30) ?: __('Bekijk de :title van ModulaireHuisvesting.nl: kopen of huren, met transport en plaatsing. Vraag vrijblijvend informatie aan.', ['title' => $unit->title])),
        ]);
    }

    /**
     * A unit or category whose slug has changed leads to its new URL through a redirect from the admin; any other
     * unknown slug is a 404.
     */
    private function redirectOrFail(Request $request): RedirectResponse
    {
        $redirect = Locale::isSource() ? Redirect::query()->where('from_path', Redirect::normalize($request->path()))->first() : null;

        abort_if($redirect === null, 404);

        $redirect->increment('hits');

        return redirect(SiteUrl::absolute($redirect->to_path), $redirect->status_code);
    }
}
