<?php

namespace App\Services;

use App\Models\Unit;
use App\Models\UnitTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Searches the units of the /modulaire-units/ overview (published units made with the unit designer), for the search
 * bar in the header and the search page. Every word of the search term has to occur somewhere in the unit: in the
 * title, the excerpt, the content or the name of one of its terms (type, condition, offer). "kantine" therefore also
 * finds a unit of the type "Kantine unit" whose text does not mention a canteen.
 */
class UnitSearch
{
    public const CONDITION_NEW = 'new';

    public const CONDITION_USED = 'used';

    /**
     * The filter in the search bar => the slug of the term in the "conditie" taxonomy.
     *
     * @var array<string, string>
     */
    public const CONDITION_TERMS = [
        self::CONDITION_NEW => 'nieuw',
        self::CONDITION_USED => 'gebruikt',
    ];

    /**
     * The filter choices with their label, in the order of the dropdown.
     *
     * @return array<string, string>
     */
    public static function conditions(): array
    {
        return [
            self::CONDITION_NEW => __('Nieuw'),
            self::CONDITION_USED => __('Gebruikt'),
        ];
    }

    /**
     * @return Collection<int, Unit>
     */
    public function search(string $term, string $condition, ?int $limit = null): Collection
    {
        return $this->query($term, $condition)
            ->with('terms')
            ->orderBy('sort')
            ->oldest()
            ->oldest('id')
            ->when($limit !== null, fn (Builder $query) => $query->limit($limit))
            ->get();
    }

    public function count(string $term, string $condition): int
    {
        return $this->query($term, $condition)->count();
    }

    /**
     * @return Builder<Unit>
     */
    private function query(string $term, string $condition): Builder
    {
        $query = Unit::query()->published()->translated()->whereNotNull('user_id');

        $hasCondition = fn (string $condition) => fn (Builder $terms) => $terms
            ->where('taxonomy', UnitTerm::CONDITION)
            ->where('slug', self::CONDITION_TERMS[$condition]);

        // "Gebruikt" only shows units marked as used. "Nieuw" shows every other unit too: a unit without a condition
        // (most units made with the designer) counts as new, so it does not disappear from the default search.
        if ($condition === self::CONDITION_USED) {
            $query->whereHas('terms', $hasCondition(self::CONDITION_USED));
        } elseif ($condition === self::CONDITION_NEW) {
            $query->where(fn (Builder $new) => $new
                ->whereHas('terms', $hasCondition(self::CONDITION_NEW))
                ->orWhereDoesntHave('terms', $hasCondition(self::CONDITION_USED)));
        }

        foreach (self::words($term) as $word) {
            $like = '%'.$word.'%';

            $query->where(fn (Builder $match) => $match
                ->whereLocalizedLike(['title', 'excerpt', 'content'], $like)
                ->orWhereHas('terms', fn (Builder $terms) => $terms->whereLocalizedLike(['name'], $like)));
        }

        return $query;
    }

    /**
     * The separate words of the search term, at most five, without the wildcards of a LIKE query.
     *
     * @return list<string>
     */
    private static function words(string $term): array
    {
        $words = preg_split('/\s+/', Str::of($term)->replace(['%', '_'], ' ')->trim()->toString(), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_slice($words, 0, 5);
    }
}
