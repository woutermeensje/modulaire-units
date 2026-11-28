<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * Unit pages showed AI-generated images (ChatGPT) in the hero and as og:image. Where an own photo of a delivered unit
 * fits the page, it replaces them. A field only changes while it still holds an AI image, so an image chosen in the
 * CMS stays.
 */
return new class extends Migration
{
    private const AI_MARKER = 'ChatGPT-Image';

    /**
     * @var array<string, string>
     */
    private const PHOTOS = [
        'huren/portiersloge' => '/images/units/portiersloge-huren-ziekenhuisterrein.webp',
        'kopen/portiersloge' => '/images/units/portiersloge-kopen-panoramaraam.webp',
        'huren/kantoorunits' => '/images/units/kantoorunit-twee-ramen.webp',
        'kopen/kantoorunits' => '/images/units/kantoorunit-twee-ramen.webp',
        'huren/flex-units' => '/images/units/flex-units-gekoppeld.webp',
        'kopen/flex-units' => '/images/units/flex-units-gekoppeld.webp',
        'kopen/schakelunits' => '/images/units/schakelunits-gestapeld-met-trap.webp',
        'huren/kantines' => '/images/units/kantine-unit-gestapeld-werkplaats.webp',
        'kopen/kantine' => '/images/units/kantine-unit-gestapeld-werkplaats.webp',
    ];

    public function up(): void
    {
        foreach (self::PHOTOS as $path => $photo) {
            $page = Page::query()->where('path', $path)->first();

            if ($page === null) {
                continue;
            }

            if ($this->isAiImage($page->featured_image)) {
                $page->featured_image = $photo;
            }

            if ($this->isAiImage($page->og_image)) {
                $page->og_image = $photo;
            }

            $hero = $page->hero;

            if (is_array($hero) && $this->isAiImage($hero['image'] ?? null)) {
                $hero['image'] = $photo;
                $page->hero = $hero;
            }

            if ($page->isDirty()) {
                $page->save();
            }
        }
    }

    public function down(): void
    {
        //
    }

    private function isAiImage(mixed $value): bool
    {
        return is_string($value) && str_contains($value, self::AI_MARKER);
    }
};
