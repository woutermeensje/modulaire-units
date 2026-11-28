<?php

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Redirect;
use Illuminate\Database\Migrations\Migration;

/**
 * Removes the /advies/ page (only "neem contact op met onze medewerkers" and two buttons) together with its footer
 * link; the URL gets a 301 to /contact/, so visitors and links that still point to it arrive at the contact page.
 */
return new class extends Migration
{
    private const PATH = 'advies';

    private const TARGET = '/contact/';

    public function up(): void
    {
        Page::query()->where('path', self::PATH)->delete();

        MenuItem::query()->whereIn('url', ['/'.self::PATH.'/', '/'.self::PATH])->delete();

        if (Page::query()->where('path', trim(self::TARGET, '/'))->exists()) {
            Redirect::query()->firstOrCreate(['from_path' => Redirect::normalize(self::PATH)], ['to_path' => self::TARGET, 'status_code' => 301]);
        }
    }

    /**
     * Only the redirect is removed; the page and its footer link are gone for good.
     */
    public function down(): void
    {
        Redirect::query()->where('from_path', Redirect::normalize(self::PATH))->where('to_path', self::TARGET)->delete();
    }
};
