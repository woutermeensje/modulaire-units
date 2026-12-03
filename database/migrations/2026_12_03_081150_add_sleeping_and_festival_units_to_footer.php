<?php

use App\Models\MenuItem;
use Illuminate\Database\Migrations\Migration;

/**
 * SEO audit (December 2026): the slaapunits pages and the festival units page had no links from the rest of the
 * site, so they get a link in the footer column of their section. A link that is already in the footer is left alone.
 */
return new class extends Migration
{
    /**
     * Footer column (label) => [label => URL] of the pages added to it.
     *
     * @var array<string, array<string, string>>
     */
    private const FOOTER_LINKS = [
        'HUREN' => ['Slaapunits' => '/huren/slaapunits/', 'Festival units' => '/huren/festivals-units/'],
        'KOPEN' => ['Slaapunits' => '/kopen/slaapunits/'],
    ];

    public function up(): void
    {
        foreach (self::FOOTER_LINKS as $column => $links) {
            $parent = MenuItem::query()->where('menu', 'footer')->whereNull('parent_id')->where('label', $column)->first();

            foreach ($parent === null ? [] : $links as $label => $url) {
                if (! MenuItem::query()->where('menu', 'footer')->where('url', $url)->exists()) {
                    MenuItem::query()->create([
                        'menu' => 'footer',
                        'parent_id' => $parent->id,
                        'label' => $label,
                        'url' => $url,
                        'sort' => (int) $parent->children()->max('sort') + 1,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        foreach (self::FOOTER_LINKS as $column => $links) {
            MenuItem::query()->where('menu', 'footer')->whereIn('url', array_values($links))
                ->whereHas('parent', fn ($query) => $query->where('label', $column))->delete();
        }
    }
};
