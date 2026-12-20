<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\Unit;
use App\Models\UnitTerm;
use App\Services\UnitSearch;
use App\Support\SiteUrl;
use App\Support\UnitRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The live suggestions under the search bar in the header (resources/js/site/shop-search.js): the first units that
 * match while the visitor is typing, with a link to all results on the search page.
 */
class SearchSuggestionController extends Controller
{
    public const MIN_LENGTH = 2;

    public const LIMIT = 6;

    public function __invoke(Request $request, UnitSearch $unitSearch): JsonResponse
    {
        $term = SearchController::termFrom($request);
        $type = SearchController::typeFrom($request);

        if (mb_strlen($term) < self::MIN_LENGTH) {
            return response()->json(['units' => [], 'total' => 0, 'url' => null]);
        }

        return response()->json([
            'units' => $unitSearch->search($term, $type, self::LIMIT)->map(fn (Unit $unit): array => [
                'title' => $unit->title,
                'url' => $unit->url(),
                // A configured unit is drawn in the browser like its 3D view on /modulaire-units/; the stored 3D photo is only used without WebGL.
                'viewer' => ($viewer = $unit->viewer()) ? ['configuration' => $viewer['configuration'], 'dimensions' => $viewer['dimensions']] : null,
                'image' => ($image = $unit->photo3d()) ? SiteUrl::media(Media::variant($image, 'medium')) : null,
                'type' => $unit->termsFor(UnitTerm::TYPE)->pluck('name')->implode(', ') ?: null,
                'price' => $unit->hasBuyPrice()
                    ? __('Vanaf :price', ['price' => $unit->buyPrice()])
                    : $unit->rentPrice(),
            ])->values(),
            'backdrops' => UnitRenderer::BACKDROPS,
            'total' => $unitSearch->count($term, $type),
            'url' => SiteUrl::route('search', ['s' => $term, 'type' => $type]),
        ]);
    }
}
