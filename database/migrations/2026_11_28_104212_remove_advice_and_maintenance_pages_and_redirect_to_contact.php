<?php

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Redirect;
use Illuminate\Database\Migrations\Migration;

/**
 * Removes the /advies/ page (only "neem contact op met onze medewerkers" and two buttons) and the empty /onderhoud/
 * page, together with their footer links; both URLs get a 301 to /contact/, so visitors and links that still point
 * to them arrive at the contact page.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const PATHS = ['advies', 'onderhoud'];

    private const TARGET = '/contact/';

    public function up(): void
    {
        $hasTarget = Page::query()->where('path', trim(self::TARGET, '/'))->exists();

        foreach (self::PATHS as $path) {
            Page::query()->where('path', $path)->delete();

            MenuItem::query()->whereIn('url', ['/'.$path.'/', '/'.$path])->delete();

            if ($hasTarget) {
                Redirect::query()->firstOrCreate(['from_path' => Redirect::normalize($path)], ['to_path' => self::TARGET, 'status_code' => 301]);
            }
        }
    }

    /**
     * Only the redirects are removed; the pages and their footer links are gone for good.
     */
    public function down(): void
    {
        foreach (self::PATHS as $path) {
            Redirect::query()->where('from_path', Redirect::normalize($path))->where('to_path', self::TARGET)->delete();
        }
    }
};
