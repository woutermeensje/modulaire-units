<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * /opties/ showed nothing but a copy of the home page hero and its title. The hero goes and the page gets three
 * blocks with a photo: huur, koop and inkoop of gebruikte units (shown as cards, see PageController::BLOCK_PAGES). The hero only
 * goes while it is still that copy and the text only comes while the page is still empty, so edits in the CMS stay.
 */
return new class extends Migration
{
    private const PATH = 'opties';

    private const OLD_HERO_SUBTITLE = 'Neem contact op met ons team en laat je adviseren in de keuze voor de beste unit.';

    private const CONTENT = <<<'HTML'
        <h1>Opties</h1>
        <p>Bij ModulaireHuisvesting.nl kun je modulaire units huren en kopen. Heb je zelf gebruikte units die je niet meer nodig hebt? Dan kopen we die ook in.</p>
        <h2>Huur</h2>
        <p><img src="/images/units/portiersloge-huren-ziekenhuisterrein.webp" alt="Gehuurde portiersloge bij de ingang van een ziekenhuisterrein" width="1600" height="1000"></p>
        <p>Huur een of meer modulaire units, voor een paar maanden of voor langere tijd. Je stelt de unit zelf samen en krijgt een offerte op maat.</p>
        <p><a href="/huren/">Units huren</a></p>
        <h2>Koop</h2>
        <p><img src="/images/units/schakelunits-gestapeld-met-trap.webp" alt="Twee gestapelde schakelunits met een stalen trap in een bedrijfshal" width="1448" height="905"></p>
        <p>Koop nieuwe of gebruikte modulaire units, van één unit tot een klein project. Je kiest zelf de maat, ramen, deuren en kleuren.</p>
        <p><a href="/kopen/">Units kopen</a></p>
        <h2>Inkoop</h2>
        <p><img src="/images/units/kantoorunit-twee-ramen.webp" alt="Gebruikte kantoorunit met twee ramen op een buitenterrein" width="1600" height="1000"></p>
        <p>Heb je gebruikte modulaire units die je niet meer nodig hebt? Wij kopen ze in. Vertel ons welk type, hoeveel en in welke staat, dan laten we je weten wat we ermee kunnen.</p>
        <p><a href="/verkopen/">Je units verkopen</a></p>
        HTML;

    public function up(): void
    {
        $page = Page::query()->where('path', self::PATH)->first();

        if ($page === null) {
            return;
        }

        if (($page->hero['subtitle'] ?? null) === self::OLD_HERO_SUBTITLE) {
            $page->hero = null;
        }

        if (trim(strip_tags((string) $page->content)) === '') {
            $page->content = self::CONTENT;
        }

        $page->save();
    }

    public function down(): void
    {
        //
    }
};
