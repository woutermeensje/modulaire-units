<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * The /inrichting/ page moves to the option layout (template "option"): its hero stays, below it comes the text with
 * the "Mogelijkheden" sidebar of the rent and buy pages. Only while the page still has the old landing template, so a
 * template chosen in the CMS stays.
 */
return new class extends Migration
{
    private const PATH = 'inrichting';

    public function up(): void
    {
        Page::query()->where('path', self::PATH)->where('template', 'landing')->update(['template' => 'option']);
    }

    public function down(): void
    {
        Page::query()->where('path', self::PATH)->where('template', 'option')->update(['template' => 'landing']);
    }
};
