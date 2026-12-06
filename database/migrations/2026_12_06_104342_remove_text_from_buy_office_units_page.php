<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * The /kopen/kantoorunits/ page loses its imported Elementor text ("Kantoorunit kopen?" up to the "Contact opnemen"
 * heading) and gets a new opening line with the first headings. The fixed parts of the offer layout stay: the platform
 * line, the example units and "Hoe nu verder?". The content only changes while it still holds the imported text (or
 * is empty), so a text written in the CMS stays.
 */
return new class extends Migration
{
    private const PATH = 'kopen/kantoorunits';

    private const OLD_TEXT_MARKER = 'Wanneer is een kantoorunit kopen interessant?';

    private const CONTENT = <<<'HTML'
        <p><strong>Wat leuk dat je een kijkje neemt op Modulairehuisvesting.nl voor de aanschaf van kantoorunits, modulaire units en flex units. Op deze pagina hebben wij een overzicht gemaakt van de mogelijkheden m.b.t. het kopen van modulaire kantoorunits.</strong></p>
        <h2>Wat kost een modulaire kantoorunit?</h2>
        <h2>Wat zijn de mogelijkheden?</h2>
        HTML;

    public function up(): void
    {
        $page = Page::query()->where('path', self::PATH)->first();

        if ($page === null) {
            return;
        }

        $content = trim((string) $page->content);

        if ($content !== '' && ! str_contains($content, self::OLD_TEXT_MARKER)) {
            return;
        }

        $page->content = self::CONTENT;
        $page->save();
    }

    public function down(): void
    {
        //
    }
};
