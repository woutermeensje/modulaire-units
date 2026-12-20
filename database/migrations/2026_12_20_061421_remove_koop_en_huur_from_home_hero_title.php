<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * The hero title of the home page loses "(zowel koop als huur)": the two blocks under it (kopen and huren) say that now.
 * The title only changes while it still holds that text, so a title written in the CMS stays.
 */
return new class extends Migration
{
    private const OLD_TEXT = ' (zowel koop als huur)';

    public function up(): void
    {
        $page = Page::query()->where('path', '')->first();
        $hero = $page?->hero;

        if (! is_array($hero) || ! str_contains((string) ($hero['title'] ?? ''), self::OLD_TEXT)) {
            return;
        }

        $hero['title'] = str_replace(self::OLD_TEXT, '', $hero['title']);
        $page->hero = $hero;
        $page->save();
    }

    public function down(): void
    {
        //
    }
};
