<?php

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Redirect;
use Illuminate\Database\Migrations\Migration;

/**
 * Removes the /ons-team/ page and its link in the Contact dropdown; the URL gets a 301 to /over-ons/, so visitors and
 * links that still point to it arrive at the page about the company.
 */
return new class extends Migration
{
    private const PATH = 'ons-team';

    private const TARGET = '/over-ons/';

    public function up(): void
    {
        Page::query()->where('path', self::PATH)->delete();

        MenuItem::query()->whereIn('url', ['/'.self::PATH.'/', '/'.self::PATH])->delete();

        if (Page::query()->where('path', trim(self::TARGET, '/'))->exists()) {
            Redirect::query()->firstOrCreate(['from_path' => Redirect::normalize(self::PATH)], ['to_path' => self::TARGET, 'status_code' => 301]);
        }
    }

    /**
     * Only the redirect is removed; the page and its menu link are gone for good.
     */
    public function down(): void
    {
        Redirect::query()->where('from_path', Redirect::normalize(self::PATH))->where('to_path', self::TARGET)->delete();
    }
};
