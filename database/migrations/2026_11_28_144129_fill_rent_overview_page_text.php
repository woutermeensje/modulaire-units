<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * The /huren/ overview page only had the imported Elementor heading with one line ("ModulaireHuisvesting.nl biedt
 * organisaties de mogelijkheden...") and an old [units_catalog] tag that renders nothing. It gets its own text. The
 * opening line about the platform and the "Hoe nu verder?" closing with phone and e-mail come from the offer layout,
 * so they are not in the content. The content only changes while it still holds that old text, so a text written in
 * the CMS stays.
 */
return new class extends Migration
{
    private const PATH = 'huren';

    private const OLD_TEXT = 'Modulaire units huren ModulaireHuisvesting.nl biedt organisaties de mogelijkheden om tijdelijk en lange termijn modulaire units te huren.';

    private const CONTENT = <<<'HTML'
        <h2>Modulaire units huren</h2>
        <p>Wat leuk dat je een kijkje neemt naar de huurmogelijkheden van Modulaire Huisvesting. Wij zijn gespecialiseerd in de verhuur van modulaire units. Op deze pagina hebben wij een overzicht gemaakt van een aantal verschillende mogelijkheden.</p>
        <h2>Korte &amp; lange termijn</h2>
        <p>De vraag vanuit onze opdrachtgevers kan flink variëren. Van een aantal weken tot meerdere jaren. Waarbij sommige units tot wel vijf jaar (of langer) worden gehuurd. Ook is er de mogelijkheid van huur met optie tot koop (waar veel gebruik van wordt gemaakt). Zo kan een bedrijf een tijdelijke unit nodig hebben als kantine voor het personeel tijdens een verbouwing. Of een school die lange termijn gaat verbouwen en voor een paar jaar tijdelijke huisvesting nodig heeft voor de lokalen.</p>
        <h2>Maatwerk (ook bij huur)</h2>
        <p>Het huren van modulaire units is ook bij tijdelijke huur bijna altijd maatwerk. Wel of geen airco, wel of geen sanitaire voorzieningen, wel of geen keukenblok, dubbele ramen of enkele ramen? En ga zo maar door. Daarom stellen wij de units altijd (zoveel als mogelijk) af op jouw vraag. Je kan ook je eigen units samenstellen via onze <a href="#unit-samensteller">unit configurator</a>.</p>
        <h2>Wat kost het huren van modulaire units?</h2>
        <p>Bij standaard modulaire units (3 bij 6 meter) begint de prijs van de unit per week rond de €65,00 excl. 21% btw. Units van 3 bij 3 meter kunnen iets lager uitvallen qua prijs. Specifieke wensen zoals airco, sanitair of aanpassingen aan de inrichting kunnen de huurprijs doen oplopen. Dit zijn de tarieven exclusief transport en eventuele montage op locatie.</p>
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
