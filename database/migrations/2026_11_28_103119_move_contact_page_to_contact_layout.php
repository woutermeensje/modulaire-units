<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * The /contact/ page moves to the contact layout (template "contact"): the contact details from the settings on the
 * left, the information form on the right; the old photo and the hand-typed details in the content are no longer
 * shown. Only while the page still has the default template, so a template chosen in the CMS stays.
 */
return new class extends Migration
{
    private const PATH = 'contact';

    public function up(): void
    {
        Page::query()->where('path', self::PATH)->where('template', 'default')->update(['template' => 'contact']);
    }

    public function down(): void
    {
        Page::query()->where('path', self::PATH)->where('template', 'contact')->update(['template' => 'default']);
    }
};
