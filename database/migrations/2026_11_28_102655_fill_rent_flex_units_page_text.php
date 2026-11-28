<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * The /huren/flex-units/ page only had the imported Elementor heading with one line ("Bekijk op deze pagina het
 * complete aanbod...") and an old [units_catalog] tag that renders nothing. It gets its own text. The opening line
 * about the platform and the "Hoe nu verder?" closing come from the offer layout, so they are not in the content.
 * The content only changes while it still holds that old text, so a text written in the CMS stays.
 */
return new class extends Migration
{
    private const PATH = 'huren/flex-units';

    private const OLD_TEXT = 'Flex units huren Bekijk op deze pagina het complete aanbod van alle flex units die wij verhuren.';

    private const CONTENT = <<<'HTML'
        <h2>Flex units huren</h2>
        <p>Op deze pagina hebben wij een overzicht gemaakt van de mogelijkheden m.b.t. het huren van flex units via ons netwerk.</p>
        <p>Flex units bieden een logische oplossing als tijdelijke (of permanente) huisvesting. Zo kunnen modulaire units voor allerlei verschillende doeleinden worden geplaatst. Denk aan een bouwplaats waar een tijdelijke kantine nodig is. Of juist een fabriek of warehouse waar kantoren nodig zijn. Die dan tijdelijk gehuurd kunnen worden. Overigens is het begrip "tijdelijk" hier wel vrij breed interpreteerbaar. Zo kan je een unit al huren voor een paar weken tot meerdere jaren. Waarbij dit kan oplopen in sommige gevallen tot wel tien jaar. Ook al kiezen de meeste organisaties vaak binnen een paar jaar wel voor een eigen permanente optie.</p>
        <h2>Zo gaan wij te werk</h2>
        <p>Het huren van flex units, modulaire units en tijdelijke huisvesting is bijna altijd maatwerk. Ook al werken wij over het algemeen maar met één type unit, zo zijn er altijd verschillende wensen per opdrachtgever. Denk bijvoorbeeld aan wel of geen airco in een unit, huur of koop, de locatie, geschakelde units of gestapelde units (of beide), wel of geen trap, wel of geen opstapje, extra ramen of aangepaste afmetingen. Neem daarom gewoon <a href="/contact/">contact met ons op</a> of stel eerst je eigen unit even samen via onze <a href="#unit-samensteller">unit configurator</a>.</p>
        HTML;

    public function up(): void
    {
        $page = Page::query()->where('path', self::PATH)->first();

        if ($page === null || ! $this->holdsOldText((string) $page->content)) {
            return;
        }

        $page->content = self::CONTENT;
        $page->save();
    }

    public function down(): void
    {
        //
    }

    /**
     * True while the visible text of the content is still the imported text (shortcode tags and whitespace left aside;
     * the Elementor markup has no space between the heading and the line below it).
     */
    private function holdsOldText(string $content): bool
    {
        $text = (string) preg_replace('/\[[a-z_]+[^\]]*\]/i', '', $content);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return $this->withoutWhitespace($text) === $this->withoutWhitespace(self::OLD_TEXT);
    }

    private function withoutWhitespace(string $text): string
    {
        return (string) preg_replace('/[\s\x{A0}]+/u', '', $text);
    }
};
