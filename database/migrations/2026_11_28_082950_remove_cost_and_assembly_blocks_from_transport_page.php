<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * The /transport-plaatsing/ page had two image-and-text blocks below the intro: "De Kosten" and "Montage & Plaatsing".
 * Both go, and the heading shortens to "Transport & Plaatsing". Each change only happens while the old block or the
 * old heading is still there, so a text changed in the CMS stays.
 */
return new class extends Migration
{
    private const PATH = 'transport-plaatsing';

    private const FIRST_BLOCK = 'elementor-element-c8eee8c';

    private const SECOND_BLOCK = 'elementor-element-aa9207d';

    private const OLD_HEADING = '<h1>Transport &amp; Plaatsing van Modulaire Units &amp; Containers</h1>';

    private const NEW_HEADING = '<h1>Transport &amp; Plaatsing</h1>';

    public function up(): void
    {
        $page = Page::query()->where('path', self::PATH)->first();

        if ($page === null) {
            return;
        }

        $content = (string) $page->content;
        $pattern = '/<section\b[^>]*\b'.self::FIRST_BLOCK.'\b.*\b'.self::SECOND_BLOCK.'\b.*<\/section>/s';

        if (preg_match($pattern, $content)) {
            $content = (string) preg_replace($pattern, '', $content);
        }

        $content = str_replace(self::OLD_HEADING, self::NEW_HEADING, $content);

        if ($content === $page->content) {
            return;
        }

        $page->content = $content;
        $page->save();
    }

    public function down(): void
    {
        //
    }
};
