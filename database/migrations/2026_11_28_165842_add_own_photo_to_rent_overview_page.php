<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * The /huren/ overview page had no image at all, so the image block on the right of the hero stayed empty and the page
 * had no og:image. It gets an own photo of delivered units. A field only changes while it is still empty, so an image
 * chosen in the CMS stays.
 */
return new class extends Migration
{
    private const PATH = 'huren';

    private const PHOTO = '/images/units/schakelunits-gestapeld-met-trap.webp';

    public function up(): void
    {
        $page = Page::query()->where('path', self::PATH)->first();

        if ($page === null) {
            return;
        }

        if (blank($page->featured_image)) {
            $page->featured_image = self::PHOTO;
        }

        if (blank($page->og_image)) {
            $page->og_image = self::PHOTO;
        }

        if ($page->isDirty()) {
            $page->save();
        }
    }

    public function down(): void
    {
        //
    }
};
